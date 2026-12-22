#!/bin/bash
# Install once in the cPanel home directory, outside public_html.
set -euo pipefail
umask 077
export PATH="/usr/local/cpanel/3rdparty/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
export GIT_TERMINAL_PROMPT=0
cd "$HOME"
mkdir -p colm-deploy
cd colm-deploy
state=$PWD
if command -v flock >/dev/null; then
    exec 9>deploy.lock
    flock -n 9 || exit 0
else
    mkdir running 2>/dev/null || exit 0
fi
release=''
cleanup() {
    if [[ $release == "$state"/release.* ]]; then rm -rf -- "$release"; fi
    if ! command -v flock >/dev/null; then rmdir running; fi
}
trap cleanup EXIT
exec >last-run.log 2>&1
date -u

# Only the .pub file goes into the GitHub repository's read-only deploy keys.
if [[ ! -s github_key ]]; then
    ssh-keygen -q -t ed25519 -N '' -C 'authorcolmbenedict-cpanel' -f github_key
fi
# GitHub's published Ed25519 host key, pinned for noninteractive SSH.
echo 'github.com,[ssh.github.com]:443 ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl' > known_hosts
export GIT_SSH_COMMAND="ssh -F /dev/null -o BatchMode=yes -o IdentitiesOnly=yes -o ConnectTimeout=12 -o StrictHostKeyChecking=yes -o UserKnownHostsFile=$state/known_hosts -i $state/github_key"
export GIT_DIR="$state/code.git"
if [[ ! -d $GIT_DIR ]]; then git init --bare --quiet "$GIT_DIR"; fi
remote=git@github.com:MustafaDev-MD/authorcolmbenedict.git
ref=+refs/heads/main:refs/heads/main
# While the deploy key awaits GitHub verification, the public repository
# can supply main over HTTPS. Stop using that route after
# the first successful SSH pull, including if the key is later revoked.
if git fetch -q --no-tags --depth=1 "$remote" "$ref" 2>ssh.log; then
    touch ssh-ready
    echo 'Source: GitHub SSH'
elif [[ ! -e ssh-ready ]] && grep -q 'Permission denied (publickey)' ssh.log; then
    echo 'Source: public GitHub HTTPS while awaiting initial key approval'
    git -c http.followRedirects=false -c credential.helper= fetch -q --no-tags --depth=1 \
        https://github.com/MustafaDev-MD/authorcolmbenedict.git "$ref"
else
    cat ssh.log >&2
    exit 1
fi
revision=$(git rev-parse --verify refs/heads/main)
echo "GitHub main $revision"
previous=''
if [[ -s deployed ]]; then previous=$(cat deployed); fi
if [[ $previous == "$revision" ]]; then echo 'Up to date'; exit 0; fi

# Never check out a branch on top of a live site. The first release is limited
# to the contact changes because cPanel already has newer files than old main.
[[ -f "$HOME/app/config.php" && -f "$HOME/public_html/index.php" && -s "$HOME/data/site.sqlite" ]]
if [[ -z $previous ]]; then
    git cat-file -e "$revision:app/contact.php"
    printf '%s\0' app/author-mail.php app/bootstrap.php app/contact.php app/layout.php \
        public/admin/_layout.php public/admin/messages.php public/admin/settings.php \
        public/assets/js/contact.js public/contact.php public/index.php > paths
else
    git diff --no-renames --diff-filter=AMT --name-only -z "$previous" "$revision" -- app public > paths
fi

# Validate all files and save originals privately before publishing any changes.
release=$(mktemp -d "$state/release.XXXXXXXX")
backup="$state/backups/$revision"
mkdir -p "$backup"
files=()
while IFS= read -r -d '' path; do
    case "$path" in
        app/config*.php|public/uploads/*) continue ;;
        app/*.php|public/*.php|public/assets/*|public/robots.txt) ;;
        *) continue ;;
    esac
    [[ $path =~ ^(app|public)/([a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-][a-zA-Z0-9_.-]*\.(php|js|css|txt|html|png|jpg|jpeg|gif|webp|avif|ico|svg|woff|woff2|ttf|mp4|webm|json)$ ]] || continue
    [[ $(git ls-tree "$revision" -- "$path") == 100644* || $(git ls-tree "$revision" -- "$path") == 100755* ]]
    target=$path
    if [[ $path == public/* ]]; then target="public_html/${path#public/}"; fi
    dir=${target%/*}
    # A link in the destination path must never redirect a write into stored data.
    [[ $(realpath -m "$HOME/$target") == "$HOME/$target" && ! -L "$HOME/$target" ]]
    mkdir -p "$release/$dir" "$backup/$dir"
    git cat-file blob "$revision:$path" > "$release/$target"
    if [[ $target == *.php ]]; then php -l "$release/$target"; fi
    chmod 644 "$release/$target"
    if [[ -f "$HOME/$target" ]]; then
        if cmp -s "$HOME/$target" "$release/$target"; then continue; fi
        if [[ ! -e "$backup/$target" ]]; then cp -p "$HOME/$target" "$backup/$target"; fi
    fi
    files+=("$target")
done < paths

for target in "${files[@]}"; do
    mkdir -p -m 755 "$HOME/${target%/*}"
    mv -f "$release/$target" "$HOME/$target"
    echo "Published $target"
done
echo "$revision" > deployed.new
mv -f deployed.new deployed
git update-ref refs/deployed/current "$revision"
echo "$(date -u) Deployed $revision (${#files[@]} files)" >> history.log
echo 'Deployment complete'

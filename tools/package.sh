#!/bin/sh
# Build a release tarball from a tag: tools/package.sh v3_4_0-N [output-dir]
#
# Produces iopnBranding-<tag>.tar.gz (single top-level iopnBranding/ directory,
# runtime files only; see .gitattributes) and iopnBranding-<tag>.tar.gz.sha256.
# Built with git archive from the tagged commit, so the same tag always gives
# the same tar stream -- but NOT the same .tar.gz: GNU gzip (the release
# runner) and Apple/BSD gzip compress it differently even with -n. Only the
# sha256 of the release workflow's build matches the published .sha256.
set -eu

tag=${1:?usage: tools/package.sh <tag> [output-dir]}
outdir=${2:-dist}

case "$tag" in
    v[0-9]*_[0-9]*_[0-9]*-[0-9]*) ;;
    *) echo "error: tag must look like v3_4_0-N or v3_5_0-N, got '$tag'" >&2; exit 1 ;;
esac

cd "$(git rev-parse --show-toplevel)"
commit=$(git rev-parse --verify --quiet "refs/tags/$tag^{commit}") || {
    echo "error: tag '$tag' not found" >&2
    exit 1
}

# vX_Y_Z-N must match <release>X.Y.Z.N</release> in the tagged version.xml.
expected=$(printf '%s' "${tag#v}" | tr '_-' '..')
release=$(git show "$commit:version.xml" | sed -n 's:.*<release>\(.*\)</release>.*:\1:p')
if [ "$release" != "$expected" ]; then
    echo "error: version.xml release is '$release' but tag '$tag' expects '$expected'" >&2
    exit 1
fi

mkdir -p "$outdir"
name="iopnBranding-$tag.tar.gz"
git archive --format=tar --prefix=iopnBranding/ "$commit" | gzip -n -9 > "$outdir/$name"
if command -v sha256sum >/dev/null 2>&1; then
    (cd "$outdir" && sha256sum "$name" > "$name.sha256")
else
    (cd "$outdir" && shasum -a 256 "$name" > "$name.sha256")
fi

echo "$outdir/$name"
cat "$outdir/$name.sha256"

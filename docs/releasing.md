# Before a release

1. All tests pass on this computer, and GitHub Actions is green.
2. The new version is in `CHANGELOG.md`. The version itself comes from the git tag.
3. Every PHP example in the README was run and gives what the README says.
4. Screenshots, the demo GIF and the texts show what this version really does. Look at each picture in the README next to the real screen.
5. `python tools/check_docs.py --web` finds no broken links.
6. The package was installed in an empty Composer project. GitHub Actions does this for the branch, and for the published version once it is on Packagist.
7. Tag, publish the release and thank everyone who helped by name.

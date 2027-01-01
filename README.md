# Pakistani.fi

The WordPress theme (`pakistani-fi/`) and portal plugin (`pakistani-fi-portal/`) behind Pakistani.fi.

## Releasing a change

1. Raise the version of what changed: `Version:` in `pakistani-fi/style.css`, or both `Version:` and `PF_VERSION` in `pakistani-fi-portal/pakistani-fi-portal.php`.
2. Add a dated section at the top of `CHANGELOG.md`.
3. Merge to the default branch. GitHub Actions builds the zips and publishes a release.

WordPress checks for a new release about twice a day and shows an Update button. Nothing installs until someone presses it, unless automatic updates are switched on in WordPress.

## Keep out of this repository

The code is meant to be public. Passwords, keys, personal email addresses and the WhatsApp invite link are typed into WordPress and stored there. The build stops if it finds an invite link.

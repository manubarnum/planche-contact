#!/usr/bin/env bash
# Regenerates languages/planche-contact.pot, merges it into every .po and compiles the .mo files.
# Requires GNU gettext (xgettext, msgmerge, msgfmt). Run from anywhere.
set -euo pipefail

cd "$(dirname "$0")/.."

DOMAIN=planche-contact
POT=languages/$DOMAIN.pot
VERSION=$(sed -n 's/^ \* Version:[[:space:]]*//p' planche-contact.php)
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

# Plugin header strings (not seen by xgettext): extracted into a throwaway PHP file.
{
	echo '<?php'
	for field in 'Plugin Name' 'Description'; do
		value=$(sed -n "s/^ \* $field:[[:space:]]*//p" planche-contact.php | sed "s/'/\\\\'/g")
		echo "/* translators: $field of the plugin */"
		echo "__( '$value', '$DOMAIN' );"
	done
} > "$TMP/plugin-header.php"

# shellcheck disable=SC2046
xgettext --language=PHP --from-code=UTF-8 --add-comments=translators: --sort-by-file \
	--keyword=__ --keyword=_e --keyword=esc_html__ --keyword=esc_html_e \
	--keyword=esc_attr__ --keyword=esc_attr_e --keyword=_x:1,2c --keyword=_ex:1,2c \
	--keyword=esc_html_x:1,2c --keyword=esc_attr_x:1,2c --keyword=_n:1,2 --keyword=_nx:1,2,4c \
	--package-name="Planche Contact" --package-version="$VERSION" \
	--msgid-bugs-address="https://github.com/manubarnum/planche-contact/issues" \
	-o "$TMP/$DOMAIN.pot" $(git ls-files '*.php') "$TMP/plugin-header.php"

# Clean header: no temp paths, proper charset, fixed metadata.
sed -e "s#$TMP/plugin-header.php#planche-contact.php#g" \
	-e 's/charset=CHARSET/charset=UTF-8/' \
	-e 's/^"Language-Team: LANGUAGE <LL@li.org>\\n"$/"Language-Team: \\n"/' \
	-e 's/^"Last-Translator: FULL NAME <EMAIL@ADDRESS>\\n"$/"Last-Translator: \\n"/' \
	-e '/^# SOME DESCRIPTIVE TITLE\./c\# Copyright (C) Planche Contact contributors' \
	-e '/^# Copyright (C) YEAR /d' \
	-e '/^# This file is distributed under the same license/c\# This file is distributed under the GPL-2.0-or-later license.' \
	-e '/^# FIRST AUTHOR <EMAIL@ADDRESS>, YEAR\./d' \
	-e '/^#, fuzzy$/{N;/msgid ""/s/^#, fuzzy\n//}' \
	"$TMP/$DOMAIN.pot" > "$POT"

for po in languages/"$DOMAIN"-*.po; do
	[ -e "$po" ] || continue
	msgmerge --quiet --update --backup=none --no-fuzzy-matching "$po" "$POT"
	msgfmt --check --statistics -o "${po%.po}.mo" "$po"
done

echo "OK: $POT"

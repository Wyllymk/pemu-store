#!/usr/bin/env node

import AdmZip from 'adm-zip';
import { fileURLToPath } from 'url';
import { dirname, join } from 'path';
import { readFileSync } from 'fs';

const args = process.argv.slice(2);
const slug = args[0];

if (slug) {
	const __dirname = dirname(fileURLToPath(import.meta.url));
	const zipFilePath = join(__dirname, '..', `${slug}.zip`);
	const themeDir = join(__dirname, '..', 'theme');
	const headerFile = join(__dirname, '..', 'tailwind', 'custom', 'file-header.css');

	// Create the zip and add the theme directory under the slug name.
	const zip = new AdmZip();
	zip.addLocalFolder(themeDir, slug);

	// Stamp the version from the build source so the installed style.css and
	// the release tag can never drift apart.
	const header = readFileSync(headerFile, 'utf8');
	const version = (header.match(/^Version:\s*(\S+)/m) || [])[1];
	const entry = zip.getEntry(`${slug}/style.css`);

	if (version && entry) {
		const css = zip.readAsText(entry).replace(
			/^Version:.*$/m,
			`Version: ${version}`
		);
		zip.updateFile(entry, Buffer.from(css));
		console.log(`Stamped style.css with version ${version}.`);
	}

	zip.writeZip(zipFilePath);
	console.log('Theme ZIP file created.');
}

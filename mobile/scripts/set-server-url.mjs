import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const configPath = resolve(root, 'capacitor.config.json');
const url = process.argv[2];

if (!url) {
    console.error('Usage: node scripts/set-server-url.mjs https://mdelightsingerstores.com');
    process.exit(1);
}

const config = JSON.parse(readFileSync(configPath, 'utf8'));
config.server = config.server || {};
config.server.url = url.replace(/\/$/, '');
config.server.cleartext = url.startsWith('http://');
writeFileSync(configPath, JSON.stringify(config, null, 4) + '\n');
console.log('Native app will load', config.server.url);

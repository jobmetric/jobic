import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const upstream = new URL('../node_modules/lucide-static/', import.meta.url);
const tabler = new URL('../node_modules/@tabler/icons/', import.meta.url);
const local = new URL('../resources/icons/jobic/', import.meta.url);
const output = new URL('../public/icons/', import.meta.url);
const tags = require('../node_modules/lucide-static/tags.json');
const canonical = require('../node_modules/lucide-static/icon-nodes.json');
const { version } = require('../node_modules/lucide-static/package.json');
const topics = {
    content: /file|text|book|note|clipboard|folder|document|edit|pen|newspaper|write|archive|image|camera|photo|video|film|music|audio|play|volume|headphone|speaker|mic|radio/,
    navigation: /arrow|chevron|corner|move|direction|navigation|compass|map|route|locate|signpost|layout|grid|list|panel|menu|square|circle|triangle|settings|search|toggle|zoom|filter|check|alert|clock|calendar|status|pointer/,
    people: /user|person|people|face|human|body|family|baby|hand|accessibility|smile|message|mail|chat|speech|comment|phone|bell|send|language|globe|translate/,
    business: /work|briefcase|money|bank|cash|wallet|shop|cart|credit|currency|chart|graph|receipt|store|package|truck/,
    technology: /device|laptop|monitor|computer|cpu|chip|server|code|terminal|database|network|keyboard|wifi|battery|plug|usb|shield|lock|key/,
    objects: /tool|wrench|hammer|home|house|door|chair|lamp|cup|coffee|food|drink|utensil|clothing|shirt|bag|building|sport|game|plane|car|train|tree|leaf|plant|flower|weather|sun|moon|cloud|rain|snow|water|animal|bird|fish|bug|mountain|earth|fire/,
};

const groups = {};
for (const key of Object.keys(topics)) groups[key] = [];
groups.other = [];
const symbols = [];
const topicFor = (name, keywords = '') => Object.keys(topics).find(key => topics[key].test(name))
    || Object.keys(topics).find(key => topics[key].test(keywords))
    || 'other';
for (const file of readdirSync(local).filter(name => /^[a-z0-9-]+\.svg$/.test(name))) {
    const icon = file.slice(0, -4);
    const source = readFileSync(new URL(file, local), 'utf8');
    const match = source.match(/<svg\b([^>]*)>([\s\S]*?)<\/svg>/);
    if (!match) throw new Error('Invalid local SVG: '+file);
    const attributes = match[1].match(/\b(?:fill|stroke(?:-width|-linecap|-linejoin)?|viewBox)="[^"]*"/g)?.join(' ') || '';
    symbols.push(`<symbol id="${icon}" ${attributes}>${match[2]}</symbol>`);
    groups[topicFor(icon)].push([icon, 'jobic']);
}
const source = readFileSync(new URL('sprite.svg', upstream), 'utf8');
for (const [, name, body] of source.matchAll(/<symbol id="([a-z0-9-]+)" viewBox="0 0 24 24">([\s\S]*?)<\/symbol>/g)) {
    if (!Object.hasOwn(canonical, name)) continue;
    const icon = 'lucide-'+name;
    const keywords = (tags[name] || []).join(' ').toLowerCase();
    groups[topicFor(name, keywords)].push([icon, keywords]);
    symbols.push(`<symbol id="${icon}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${body}</symbol>`);
}
const tablerFilled = new URL('icons/filled/', tabler);
for (const file of readdirSync(tablerFilled).filter(name => /^[a-z0-9-]+\.svg$/.test(name))) {
    const name = file.slice(0, -4);
    const icon = 'tabler-filled-'+name;
    const body = readFileSync(new URL(file, tablerFilled), 'utf8').match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/)?.[1];
    if (!body) throw new Error('Invalid Tabler SVG: '+file);
    groups[topicFor(name)].push([icon, 'tabler filled solid']);
    symbols.push(`<symbol id="${icon}" viewBox="0 0 24 24" fill="currentColor" stroke="none">${body}</symbol>`);
}

if (symbols.length < 1500) throw new Error('Incomplete icon sprite');
mkdirSync(output, { recursive: true });
writeFileSync(new URL('picker-catalog.json', output), JSON.stringify(groups));
writeFileSync(new URL('picker-sprite.svg', output), `<!-- Includes Lucide ${version} (ISC) and Tabler (MIT). See bundled licenses. -->\n<svg xmlns="http://www.w3.org/2000/svg">\n${symbols.join('\n')}\n</svg>\n`);
writeFileSync(new URL('LICENSE-lucide', output), readFileSync(new URL('LICENSE', upstream)));
writeFileSync(new URL('LICENSE-tabler', output), readFileSync(new URL('LICENSE', tabler)));

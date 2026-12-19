import fs from 'node:fs';
import path from 'node:path';

const args = process.argv.slice(2);
const phaseArg = args.find((arg) => arg.startsWith('--phase='));
const phase = phaseArg ? phaseArg.split('=')[1] : 'general';

const root = process.cwd();
const logoPath = path.join(root, 'public', 'tn.svg');
const manifestPath = path.join(root, 'public', 'build', 'manifest.json');
const buildAssetsPath = path.join(root, 'public', 'build', 'assets');

function fail(message) {
    console.error(`[verify-logo:${phase}] ${message}`);
    process.exit(1);
}

if (!fs.existsSync(logoPath)) {
    fail('File public/tn.svg tidak ditemukan.');
}

const stat = fs.statSync(logoPath);
if (!stat.isFile() || stat.size <= 0) {
    fail('File public/tn.svg tidak valid atau kosong.');
}

if (phase === 'postbuild' || phase === 'general') {
    if (!fs.existsSync(logoPath)) {
        fail('File public/tn.svg hilang setelah build.');
    }

    if (fs.existsSync(manifestPath)) {
        const template = path.join(root, 'resources', 'views', 'app.blade.php');
        let hasStaticLogoReference = fs.readFileSync(template, 'utf8').includes('href="/tn.svg"');

        if (fs.existsSync(buildAssetsPath)) {
            const assetFiles = fs.readdirSync(buildAssetsPath).filter((name) => name.endsWith('.js') || name.endsWith('.css'));
            for (const fileName of assetFiles) {
                const filePath = path.join(buildAssetsPath, fileName);
                const content = fs.readFileSync(filePath, 'utf8');
                if (content.includes('/tn.svg')) {
                    hasStaticLogoReference = true;
                    break;
                }
            }
        }

        if (!hasStaticLogoReference) {
            fail('Referensi statis /tn.svg tidak ditemukan pada template atau hasil build.');
        }
    }
}

console.log(`[verify-logo:${phase}] OK - public/tn.svg tersedia dan tidak diproses ulang.`);

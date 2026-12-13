'use strict';
// Local-only genuine synthetic MP4 playback; no owner settings are changed.
const fs = require('fs'), os = require('os'), path = require('path'), net = require('net'), crypto = require('crypto');
const { spawn, spawnSync } = require('child_process');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '..'), tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p10d-playback-'));
const php = 'X:/apps/wamp/bin/php/php8.2.29/php.exe', wp = 'X:/apps/wamp/bin/wp-cli/wp-cli.phar', wpRoot = 'X:/apps/wamp/www/wp5';
const ffmpeg = 'C:/Users/mmhhs/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe';
const marker = crypto.randomBytes(12).toString('hex'), secret = crypto.randomBytes(32).toString('hex');
let server, browser, created = false;
function fixture(operation) {
  const r = spawnSync(php, [wp, '--path=' + wpRoot, 'eval-file', path.join(__dirname, 'p10d-playback-db.php')], { input: JSON.stringify({ operation, marker, video: path.join(tmp, 'video.mp4') }), encoding: 'utf8', windowsHide: true });
  if (r.status !== 0) throw new Error('Playback fixture failed: ' + operation);
  return JSON.parse(r.stdout);
}
async function port() { return new Promise((resolve, reject) => { const s = net.createServer(); s.on('error', reject); s.listen(0, '127.0.0.1', () => { const p = s.address().port; s.close(() => resolve(p)); }); }); }
(async () => {
  try {
    const video = path.join(tmp, 'video.mp4');
    const generated = spawnSync(ffmpeg, ['-hide_banner', '-loglevel', 'error', '-f', 'lavfi', '-i', 'color=c=olive:s=320x180:r=10:d=2', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', video], { windowsHide: true });
    if (generated.status !== 0) throw new Error('Synthetic MP4 generation failed.');
    const ids = fixture('create'); created = true;
    const n = await port(), base = `http://127.0.0.1:${n}/wp5`;
    let router = fs.readFileSync(path.join(__dirname, 'p09-http-router.php'), 'utf8');
    router = router.replace("return 0 === strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp5/wp-login.php' ) ? getenv( 'POUSTA_HTTP_TEST_HOME' ) : false;", "return getenv( 'POUSTA_HTTP_TEST_HOME' );");
    router = router.replace("$asset_roots = array(", "$asset_roots = array(\n '/wp5/wp-content/uploads/' => $wp_root . '/wp-content/uploads/',");
    router = router.replace("'jpeg' => 'image/jpeg'", "'jpeg' => 'image/jpeg', 'mp4' => 'video/mp4', 'vtt' => 'text/vtt'");
    router = router.replace("$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );", "$filter( 'pre_option_pousta_sections', static function () { return array( 'education-videos' => true ); } );\n$filter( 'pre_option_pousta_homepage', static function () { return array( 'video_text' => 'Synthetic video alternative.' ); } );\n$filter( 'pre_option_pousta_media', static function () { $ids = json_decode( getenv( 'POUSTA_P10D_IDS' ), true ); return array( 'video' => $ids['video'], 'caption_id' => $ids['caption'], 'video_verified' => true, '_video_attestation' => pousta_video_attestation( $ids['video'], $ids['caption'], 'Synthetic video alternative.' ) ); } );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );");
    const routerPath = path.join(tmp, 'router.php'); fs.writeFileSync(routerPath, router);
    server = spawn(php, ['-S', `127.0.0.1:${n}`, routerPath], { windowsHide: true, stdio: 'ignore', env: { ...process.env, POUSTA_HTTP_TEST_TOKEN: secret, POUSTA_HTTP_TEST_THEME: root, POUSTA_HTTP_TEST_HOME: base, POUSTA_HTTP_TEST_SITEURL: base, POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: '127.0.0.9', POUSTA_HTTP_TEST_SINK: path.join(tmp, 'sink'), POUSTA_P10D_IDS: JSON.stringify(ids) } });
    browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
    const page = await browser.newPage({ extraHTTPHeaders: { 'X-Pousta-Test-Token': secret } });
    await page.goto(base + '/', { waitUntil: 'domcontentloaded' });
    const element = page.locator('#education-videos video'); await element.waitFor({ state: 'visible', timeout: 15000 });
    await element.evaluate(async video => { video.muted = true; await video.play(); });
    await page.waitForFunction(() => document.querySelector('#education-videos video')?.currentTime > 0.1, null, { timeout: 15000 });
    const state = await element.evaluate(video => ({ seconds: video.currentTime, tracks: video.textTracks.length }));
    if (state.seconds <= 0.1 || state.tracks < 1) throw new Error('Synthetic video/caption playback failed.');
    console.log('Synthetic local MP4 played in Edge with a WebVTT track; real configured video was not used.');
  } finally {
    if (browser) await browser.close(); if (server) server.kill(); if (created) fixture('cleanup');
    fs.rmSync(tmp, { recursive: true, force: true });
  }
})().catch(error => { console.error(String(error.message).split('\n')[0]); process.exitCode = 1; });

<?php
/**
 * index.php — Quitar duplicados (PHP 5.4) + Export JSON PCRFCODES
 * - Quitar duplicados preservando orden o con orden A→Z / Z→A
 * - Separadores entrada/salida configurables (usa \n para líneas)
 * - Ignorar mayúsculas/minúsculas y recortar espacios
 * - Botones: Copiar salida, Descargar .txt
 * - NUEVO: Salida JSON {"PCRFCODES":"..."} + Copiar JSON + Descargar .json
 * - Modo claro/oscuro, animaciones
 * Compatible con PHP 5.4.x
 */

function remove_duplicates($text, $in_sep, $out_sep, $case_insensitive, $sort_mode, $trim_tokens)
{
    $in_sep = $in_sep === '' ? ',' : $in_sep;
    $raw = str_replace(array("\r\n", "\r"), "\n", $text);

    if ($in_sep === '\\n' || $in_sep === '\n' || $in_sep === 'LF') {
        $parts = explode("\n", $raw);
    } else {
        $normalized = str_replace("\n", $in_sep, $raw);
        $parts = explode($in_sep, $normalized);
    }

    $seen = array();
    $unique = array();

    foreach ($parts as $p) {
        $token = $trim_tokens ? trim($p) : $p;
        if ($token === '') { continue; }
        $key = $case_insensitive ? strtolower($token) : $token;
        if (!isset($seen[$key])) {
            $seen[$key] = 1;
            $unique[] = $token;
        }
    }

    if ($sort_mode === 'asc') {
        $tmp = $unique;
        sort($tmp, SORT_NATURAL | SORT_FLAG_CASE);
        $unique = $tmp;
    } elseif ($sort_mode === 'desc') {
        $tmp = $unique;
        rsort($tmp, SORT_NATURAL | SORT_FLAG_CASE);
        $unique = $tmp;
    }

    return array(
        'unique_array' => $unique,
        'input_count' => count($parts),
        'unique_count' => count($unique),
        'duplicates_removed' => count($parts) - count($unique),
    );
}

// ====== Manejo POST / defaults ======
// ====== Manejo POST / defaults ======
$default_text = isset($_POST['input_text']) ? $_POST['input_text'] : 'A1,B1,C1,A1,D2,E3,F4,B1,G5,H6,I7,J8';
$in_sep = isset($_POST['in_sep']) ? $_POST['in_sep'] : ',';
$out_sep = isset($_POST['out_sep']) ? $_POST['out_sep'] : ',';
$sort_mode = isset($_POST['sort_mode']) ? $_POST['sort_mode'] : 'keep';
$case_insensitive = isset($_POST['case_insensitive']) ? true : false;
$trim_tokens = isset($_POST['trim_tokens']) ? true : true;
$has_post = ($_SERVER['REQUEST_METHOD'] === 'POST');

$unique_array = array();
$input_count = 0;
$unique_count = 0;
$duplicates_removed = 0;

$output_text = '';
$json_text = ''; // <- NUEVO: JSON {"PCRFCODES":"..."}
if ($has_post) {
    $processed = remove_duplicates($default_text, $in_sep, $out_sep, $case_insensitive, $sort_mode, $trim_tokens);

    $unique_array = $processed['unique_array'];
    $input_count = (int)$processed['input_count'];
    $unique_count = (int)$processed['unique_count'];
    $duplicates_removed = (int)$processed['duplicates_removed'];

    // Salida normal según separador de salida
    if ($out_sep === '\\n' || $out_sep === '\n' || $out_sep === 'LF') {
        $output_text = implode("\n", $unique_array);
    } else {
        $output_text = implode($out_sep, $unique_array);
    }

    // Salida JSON (siempre coma interna, como pidió el usuario)
    $csv_for_json = implode(',', $unique_array);
    // Usamos json_encode para asegurar formato válido y escapar correcto
    $json_text = json_encode(array('PCRFCODES' => $csv_for_json));
}
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quitar Duplicados — PHP 5.4 + JSON</title>
<style>
    :root{
        --bg:#0e1116; --panel:#151a22; --muted:#97a3b6; --text:#e6edf3;
        --accent:#6a5acd; --accent-2:#8f7cf0; --ok:#27ae60; --card-shadow:0 10px 30px rgba(0,0,0,.25);
    }
    [data-theme="light"]{
        --bg:#f5f7fb; --panel:#ffffff; --muted:#5b6575; --text:#1c2128;
        --accent:#6a5acd; --accent-2:#5848c2; --card-shadow:0 10px 30px rgba(30,37,50,.12);
    }
    *{box-sizing:border-box}
    body{
        margin:0; font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
        background: radial-gradient(1200px 600px at 20% -10%, rgba(106,90,205,.2), transparent 60%),
                    radial-gradient(900px 500px at 120% 10%, rgba(106,90,205,.15), transparent 60%),
                    var(--bg);
        color:var(--text); min-height:100vh; animation: fadeIn .6s ease both;
    }
    @keyframes fadeIn{from{opacity:0; transform:translateY(6px)} to{opacity:1; transform:none}}
    .container{ max-width:1180px; margin:40px auto; padding:0 16px; }
    .header{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
    .title{
        font-family: Cinzel, serif; font-weight:700; letter-spacing:.3px;
        background: linear-gradient(90deg,var(--accent),var(--accent-2));
        -webkit-background-clip:text; background-clip:text; color:transparent; font-size:28px; margin:0;
    }
    .mode-toggle{
        border:1px solid rgba(255,255,255,.12); background:transparent; color:var(--text);
        padding:10px 14px; border-radius:14px; cursor:pointer; box-shadow: var(--card-shadow);
        display:flex; align-items:center; gap:8px; font-weight:600;
        transition: transform .12s ease, background .2s ease, border-color .2s ease;
    }
    .mode-toggle:hover{ transform: translateY(-1px); background:rgba(106,90,205,.08); border-color:rgba(106,90,205,.35) }
    .grid{ display:grid; grid-template-columns: 1fr; gap:18px; }
    @media(min-width:1100px){ .grid{ grid-template-columns: 1fr 1fr; } }
    .card{
        background:linear-gradient(180deg, rgba(255,255,255,.02), transparent), var(--panel);
        border:1px solid rgba(255,255,255,.06); border-radius:16px; padding:16px; box-shadow: var(--card-shadow);
        animation: pop .4s ease both;
    }
    @keyframes pop{from{opacity:0; transform:scale(.985)} to{opacity:1; transform:scale(1)}}
    .card h3{ margin:6px 4px 10px; font-size:16px; color:var(--muted); font-weight:700; text-transform:uppercase; letter-spacing:.08em }
    textarea, input[type="text"], select{
        width:100%; background:#0b0f14; color:#e6edf3; border:1px solid rgba(255,255,255,.08);
        border-radius:12px; padding:12px 14px; font-size:14px; outline:none;
        transition: border .15s ease, box-shadow .15s ease, transform .06s ease;
    }
    [data-theme="light"] textarea, [data-theme="light"] input[type="text"], [data-theme="light"] select{
        background:#f6f7fb; color:#1c2128; border-color:rgba(0,0,0,.08);
    }
    textarea:focus, input[type="text"]:focus, select:focus{
        border-color: var(--accent); box-shadow: 0 0 0 4px rgba(106,90,205,.15);
    }
    textarea{ min-height:220px; resize:vertical; }
    .row{ display:grid; grid-template-columns: 1fr 1fr; gap:10px; }
    .row-3{ display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px; }
    .checkbox{
        display:flex; gap:10px; align-items:center; font-size:14px; color:var(--muted);
        padding:8px 10px; border:1px dashed rgba(255,255,255,.12); border-radius:10px;
    }
    [data-theme="light"] .checkbox{ border-color: rgba(0,0,0,.12) }
    .btn{ border:none; padding:12px 14px; border-radius:14px; font-weight:700; cursor:pointer; width:100%;
        background: linear-gradient(90deg, var(--accent), var(--accent-2)); color:#fff; box-shadow: var(--card-shadow);
        transition: transform .08s ease, filter .2s ease, box-shadow .2s ease; }
    .btn:hover{ transform: translateY(-1px); filter: brightness(1.05) }
    .btn:active{ transform: translateY(0) scale(.99) }
    .btn-outline{ background:transparent; color:var(--text); border:1px solid rgba(255,255,255,.14); }
    .btn-group{ display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px }
    .stats{ display:grid; grid-template-columns: repeat(3,1fr); gap:10px; margin-top:8px; }
    .stat{ background:rgba(106,90,205,.08); border:1px solid rgba(106,90,205,.25); color:#dfe3ff;
        border-radius:12px; padding:10px; text-align:center; font-weight:700; }
    [data-theme="light"] .stat{ background:rgba(106,90,205,.08); color:#2b2f55; border-color: rgba(106,90,205,.35); }
    .badge{ display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:700;
        background: rgba(106,90,205,.2); border:1px solid rgba(106,90,205,.5); color:#dfe3ff; margin-left:8px; }
    [data-theme="light"] .badge{ color:#2b2f55 }
    .footer{ margin-top:20px; text-align:center; color:var(--muted); font-size:12px; opacity:.85; }
    .pulse { animation: pulse 1.4s ease infinite }
    @keyframes pulse { 0%,100%{ box-shadow:0 0 0 0 rgba(106,90,205,.25) } 50%{ box-shadow:0 0 0 8px rgba(106,90,205,.08) } }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1 class="title">Quitar Duplicados <span class="badge">PHP 5.4</span></h1>
        <button class="mode-toggle" id="modeBtn" type="button" title="Cambiar tema"><span id="modeIcon">🌙</span> <span id="modeText">Modo oscuro</span></button>
    </div>

    <form method="post" id="formMain" class="grid">
        <!-- ENTRADA -->
        <div class="card">
            <h3>Entrada</h3>
            <textarea 
    name="input_text" 
    id="input_text"
    onclick="if(this.value=='A1,B1,C1,A1,D2,E3,F4,B1,G5,H6,I7,J8'){this.value='';}" 
    onfocus="if(this.value=='A1,B1,C1,A1,D2,E3,F4,B1,G5,H6,I7,J8'){this.value='';}" 
    placeholder="Pega aquí tu lista..."><?php 
        echo htmlspecialchars($default_text, ENT_QUOTES, 'UTF-8'); 
    ?></textarea>


            <div class="row" style="margin-top:10px;">
                <div>
                    <label for="in_sep" class="hint">Separador de entrada (ej.: <b>,</b> | <b>\n</b> | ; )</label>
                    <input type="text" name="in_sep" id="in_sep" value="<?php echo htmlspecialchars($in_sep, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
                <div>
                    <label for="out_sep" class="hint">Separador de salida (ej.: <b>,</b> | <b>\n</b> | espacio)</label>
                    <input type="text" name="out_sep" id="out_sep" value="<?php echo htmlspecialchars($out_sep, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
            </div>

            <div class="row-3" style="margin-top:10px;">
                <div>
                    <label for="sort_mode" class="hint">Orden</label>
                    <select name="sort_mode" id="sort_mode">
                        <option value="keep"<?php if($sort_mode==='keep') echo ' selected'; ?>>Mantener orden original</option>
                        <option value="asc"<?php if($sort_mode==='asc') echo ' selected'; ?>>A → Z</option>
                        <option value="desc"<?php if($sort_mode==='desc') echo ' selected'; ?>>Z → A</option>
                    </select>
                </div>
                <div class="checkbox">
                    <input type="checkbox" name="case_insensitive" id="case_insensitive" <?php echo $case_insensitive?'checked':''; ?> />
                    <label for="case_insensitive">Ignorar mayúsculas/minúsculas</label>
                </div>
                <div class="checkbox">
                    <input type="checkbox" name="trim_tokens" id="trim_tokens" <?php echo $trim_tokens?'checked':''; ?> />
                    <label for="trim_tokens">Recortar espacios</label>
                </div>
            </div>

            <div class="btn-group" style="margin-top:12px;">
                <button class="btn pulse" type="submit" title="Procesar y quitar duplicados">Quitar duplicados</button>
                <button class="btn btn-outline" type="button" id="btnCopy" title="Copiar salida">Copiar</button>
                <button class="btn btn-outline" type="button" id="btnDownload" title="Descargar .txt">Descargar</button>
            </div>
            <div class="hint">Tip: usa <b>\n</b> para separar por líneas. El JSON siempre llevará comas internas.</div>
        </div>

        <!-- SALIDA NORMAL -->
        <div class="card">
            <h3>Salida</h3>
            <textarea id="output_text" readonly placeholder="Aquí verás el resultado sin duplicados..."><?php
                echo htmlspecialchars($output_text, ENT_QUOTES, 'UTF-8');
            ?></textarea>

            <div class="stats">
                <div class="stat">Entradas<br><?php echo (int)$input_count; ?></div>
                <div class="stat">Únicos<br><?php echo (int)$unique_count; ?></div>
                <div class="stat">Eliminados<br><?php echo (int)$duplicates_removed; ?></div>
            </div>
        </div>

        <!-- SALIDA JSON NUEVA -->
        <div class="card" style="grid-column: 1 / -1;">
            <h3>Salida JSON (PCRFCODES)</h3>
            <textarea id="json_text" readonly placeholder='{"PCRFCODES":"A,B,C,..."}'><?php
                echo $json_text ? htmlspecialchars($json_text, ENT_QUOTES, 'UTF-8') : '';
            ?></textarea>

            <div class="btn-group" style="margin-top:12px;">
                <button class="btn btn-outline" type="button" id="btnCopyJSON" title="Copiar JSON">Copiar JSON</button>
                <button class="btn btn-outline" type="button" id="btnDownloadJSON" title="Descargar JSON">Descargar JSON</button>
                <button class="btn" type="button" id="btnPretty" title="Ver/volver a minificado">Alternar Pretty</button>
            </div>
            <div class="hint">El JSON siempre usa lista separada por comas dentro de <b>"PCRFCODES"</b>, tal como solicitaste.</div>
        </div>
    </form>

    <div class="footer">
        Hecho con ❤️ y <b style="color:var(--accent)">#6a5acd</b> — Modo claro/oscuro, animaciones y exportaciones.
    </div>
</div>

<script>
// ====== Tema persistente ======
(function(){
    var root = document.documentElement;
    var saved = localStorage.getItem('dups-theme');
    if(saved){ root.setAttribute('data-theme', saved); }
    updateModeButton();

    document.getElementById('modeBtn').onclick = function(){
        var cur = root.getAttribute('data-theme') || 'dark';
        var next = (cur === 'dark') ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        localStorage.setItem('dups-theme', next);
        updateModeButton();
    };

    function updateModeButton(){
        var cur = document.documentElement.getAttribute('data-theme') || 'dark';
        var icon = document.getElementById('modeIcon');
        var text = document.getElementById('modeText');
        if(cur === 'dark'){ icon.textContent = '🌙'; text.textContent = 'Modo oscuro'; }
        else { icon.textContent = '☀️'; text.textContent = 'Modo claro'; }
    }
})();

// ====== Copiar salida normal ======
document.getElementById('btnCopy').onclick = function(){
    var ta = document.getElementById('output_text');
    ta.focus(); ta.select();
    try{ document.execCommand('copy'); flashBadge('Copiado ✔'); }
    catch(e){ flashBadge('No se pudo copiar'); }
};

// ====== Descargar .txt ======
document.getElementById('btnDownload').onclick = function(){
    var txt = document.getElementById('output_text').value || '';
    downloadBlob(txt, 'text/plain', 'sin_duplicados');
};

// ====== Copiar JSON ======
document.getElementById('btnCopyJSON').onclick = function(){
    var ta = document.getElementById('json_text');
    ta.focus(); ta.select();
    try{ document.execCommand('copy'); flashBadge('JSON copiado ✔'); }
    catch(e){ flashBadge('No se pudo copiar'); }
};

// ====== Descargar JSON ======
document.getElementById('btnDownloadJSON').onclick = function(){
    var txt = document.getElementById('json_text').value || '';
    downloadBlob(txt, 'application/json', 'pcrfcodes');
};

// ====== Alternar pretty/minificado del JSON ======
document.getElementById('btnPretty').onclick = function(){
    var ta = document.getElementById('json_text');
    var val = ta.value.trim();
    if(!val){ flashBadge('Nada que formatear'); return; }

    try{
        var obj = JSON.parse(val);
        // Si ya está pretty, lo minificamos; si está minificado, lo hacemos pretty
        if(/\n\s+/.test(val)){
            ta.value = JSON.stringify(obj);
            flashBadge('JSON minificado');
        }else{
            ta.value = JSON.stringify(obj, null, 2);
            flashBadge('JSON formateado');
        }
    }catch(e){
        flashBadge('JSON inválido');
    }
};

// ====== Utilidades ======
function downloadBlob(txt, mime, base){
    var blob = new Blob([txt], {type: mime + ';charset=utf-8'});
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    var stamp = new Date().toISOString().slice(0,19).replace(/[:T]/g,'-');
    a.download = base + '_' + stamp + (mime.indexOf('json')>-1 ? '.json' : '.txt');
    document.body.appendChild(a);
    a.click();
    setTimeout(function(){ URL.revokeObjectURL(url); a.remove(); }, 120);
}

function flashBadge(msg){
    var b = document.createElement('div');
    b.textContent = msg;
    b.style.position='fixed'; b.style.right='16px'; b.style.bottom='16px';
    b.style.padding='10px 14px'; b.style.borderRadius='12px'; b.style.fontWeight='700'; b.style.zIndex='9999';
    b.style.boxShadow='0 10px 30px rgba(0,0,0,.25)';
    var isLight = (document.documentElement.getAttribute('data-theme')==='light');
    b.style.background = isLight ? 'rgba(106,90,205,.15)' : 'rgba(106,90,205,.25)';
    b.style.border = '1px solid rgba(106,90,205,.45)';
    b.style.color = isLight ? '#2b2f55' : '#dfe3ff';
    b.style.transform='translateY(8px)'; b.style.opacity='0'; b.style.transition='all .25s ease';
    document.body.appendChild(b);
    setTimeout(function(){ b.style.opacity='1'; b.style.transform='translateY(0)'; }, 10);
    setTimeout(function(){ b.style.opacity='0'; b.style.transform='translateY(8px)'; }, 1600);
    setTimeout(function(){ if(b && b.parentNode) b.parentNode.removeChild(b); }, 1900);
}
</script>
</body>
</html>

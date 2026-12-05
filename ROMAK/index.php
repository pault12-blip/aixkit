<?php
// --- CONFIG ---
$CONFIG = [
    'HOOKS_BASE_URL' => 'http://192.168.1.86:7000',
    'HOOKS' => [
        'solo'   => 'solo',
        'submit' => 'run',
        'pipe'   => 'pipe',
        'clear'  => 'clear',
        'save'   => 'save',
        'poll'   => 'poll',
        'lib'    => 'lib',
        'delete' => 'delete',
        'find'   => 'find'
    ],
    'POLL_INTERVAL_MS' => 2000
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HR-Terminal</title>
<style>
    *, *::before, *::after { box-sizing: border-box; }

    body, html {
        margin: 0; padding: 0;
        height: 100vh; width: 100vw;
        font-family: monospace;
        background: #1e1e1e; color: #d4d4d4;
        overflow: hidden;
    }

    .main-container { display: flex; height: 100%; width: 100%; }

    .left-panel {
        width: 75%;
        display: flex; flex-direction: column;
        border-right: 2px solid #444;
    }

    .right-column {
        width: 25%;
        background: #252526;
        padding: 15px 10px 15px 20px;
        overflow-y: auto;
        display: flex; flex-direction: column;
    }

    .input-section, .bottom-section {
        display: flex; flex-direction: column;
        padding: 10px 10px 0 20px;
    }
    .input-section  { height: 40%; }
    .bottom-section { height: 50%; }

    .control-section {
        height: 10%;
        display: flex; align-items: center; justify-content: center;
        gap: 12px;
        border-top: 1px solid #444;
        border-bottom: 1px solid #444;
        background: #2d2d2d;
    }

    textarea {
        width: 100%; flex-grow: 1;
        background: #1e1e1e; color: #d4d4d4;
        border: 1px solid #444;
        padding: 8px; resize: none;
        font-family: monospace; outline: none;
    }
    textarea:focus { border-color: #0e639c; }

    button {
        padding: 10px 20px;
        cursor: pointer;
        background: #0e639c; color: white;
        border: none; font-weight: bold;
        font-family: monospace;
    }
    button:hover { background: #1177bb; }
    button:disabled { background: #555; cursor: not-allowed; }

    #solo-btn  { background: #8a5a00; }
    #solo-btn:hover { background: #a86f00; }
    #clear-btn { background: #c5c5c5; color: black; }
    #clear-btn:hover { background: #e0e0e0; }
    #save-btn  { background: #388a3e; }
    #save-btn:hover { background: #45a049; }

    .status-indicator { font-size: 12px; color: #888; }

    h3 { margin: 0 0 8px 0; font-size: 14px; color: #ccc; }

    .find-bar { display: flex; gap: 5px; margin-bottom: 8px; }
    #find-input {
        flex-grow: 1; min-width: 0;
        background: #1e1e1e; color: #d4d4d4;
        border: 1px solid #444; padding: 5px;
        font-family: monospace; outline: none;
    }
    #find-btn { padding: 5px 10px; }

    #find-output {
        display: none;            /* hidden until Find is pressed */
        flex: 0 0 50%;            /* half the right column when visible */
        min-height: 3rem;
        margin: 0 0 8px 0; padding: 6px 8px;
        background: #1e1e1e; color: #d4d4d4;
        border: 1px solid #444;
        font-family: monospace; font-size: 12px;
        white-space: pre-wrap;
        overflow: auto;
    }
    #find-output.visible { display: block; }
    #find-output b.match { font-weight: 700; background: yellow; color: black; }

    hr.sep { border: 0; border-top: 1px solid #444; margin: 12px 0; }

    #lib-list { list-style: none; padding: 0; margin: 0; }
    #lib-list li {
        margin-bottom: 5px;
        display: flex; justify-content: space-between; align-items: center;
    }
    #lib-list a {
        color: #4ec9b0; text-decoration: none;
        font-size: 13px; word-break: break-all;
        margin-right: 10px;
    }
    #lib-list a:hover { text-decoration: underline; color: #6fd5be; }

    .delete-btn {
        color: #ff3333; cursor: pointer;
        font-weight: bold; font-size: 14px;
        flex-shrink: 0;
    }
    .delete-btn:hover { color: #ff6666; }
</style>
</head>
<body>

<script>
    const CONFIG = <?php echo json_encode($CONFIG); ?>;
</script>

<div class="main-container">

    <div class="left-panel">

        <div class="input-section">
            <h3>Input</h3>
            <textarea id="input-area" placeholder="Enter text here..."></textarea>
        </div>

        <div class="control-section">
            <button id="solo-btn">Solo</button>
            <button id="submit-btn">Submit</button>
            <button id="pipe-btn">Pipe</button>
            <button id="clear-btn">Clear</button>
            <button id="save-btn">Save</button>
            <span id="status-text" class="status-indicator">Ready</span>
        </div>

        <div class="bottom-section">
            <h3>Output</h3>
            <textarea id="output-area" readonly placeholder="Results will appear here..."></textarea>
        </div>

    </div>

    <div class="right-column">

        <div class="find-bar">
            <input type="text" id="find-input" placeholder="Search...">
            <button id="find-btn">Find</button>
        </div>

        <div id="find-output"></div>

        <hr class="sep">

        <h3>Library</h3>
        <ul id="lib-list"><li>Loading...</li></ul>
    </div>

</div>

<script>
const inputArea  = document.getElementById('input-area');
const outputArea = document.getElementById('output-area');
const statusText = document.getElementById('status-text');
const soloBtn    = document.getElementById('solo-btn');
const submitBtn  = document.getElementById('submit-btn');
const pipeBtn    = document.getElementById('pipe-btn');
const clearBtn   = document.getElementById('clear-btn');
const saveBtn    = document.getElementById('save-btn');
const libList    = document.getElementById('lib-list');
const findInput  = document.getElementById('find-input');
const findBtn    = document.getElementById('find-btn');
const findOutput = document.getElementById('find-output');

const actionButtons = [soloBtn, submitBtn, pipeBtn, clearBtn, saveBtn];

let pollInterval = null;

// --- EVENT LISTENERS ---
soloBtn.addEventListener('click', handleSolo);
submitBtn.addEventListener('click', handleSubmit);
pipeBtn.addEventListener('click', handlePipe);
clearBtn.addEventListener('click', handleClear);
saveBtn.addEventListener('click', handleSave);
findBtn.addEventListener('click', handleFind);
findInput.addEventListener('keydown', e => { if (e.key === 'Enter') handleFind(); });
document.addEventListener('DOMContentLoaded', loadLib);

// --- CORE ---
async function postToHook(hookName, content) {
    const res = await fetch(`${CONFIG.HOOKS_BASE_URL}/${hookName}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'content=' + encodeURIComponent(content)
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return await res.text();
}

function setBusy(busy) {
    actionButtons.forEach(b => b.disabled = busy);
}

function startPolling() {
    if (!pollInterval) {
        pollInterval = setInterval(pollStatus, CONFIG.POLL_INTERVAL_MS);
    }
}

function stopPolling(message) {
    if (pollInterval) {
        clearInterval(pollInterval);
        pollInterval = null;
    }
    statusText.innerText = message;
    setBusy(false);
}

async function pollStatus() {
    try {
        const res = await fetch(`${CONFIG.HOOKS_BASE_URL}/${CONFIG.HOOKS.poll}`);
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const text = await res.text();
        const shortText = text.length > 40 ? text.substring(0, 40) + '...' : text;
        statusText.innerText = 'Polling: ' + shortText;

        if (text.trim() === 'ALL DONE') stopPolling('Process Complete');
    } catch (error) {
        console.error('Polling error:', error);
        stopPolling('POLLING ERROR - STOPPED');
        outputArea.value += '\n\n[POLLING ERROR] Connection failed or blocked by CORS.';
    }
}

// --- RUN-STYLE HANDLERS ---
async function runHook(hook, label) {
    try {
        outputArea.value = `Submitting to ${hook} hook...`;
        statusText.innerText = label;
        setBusy(true);

        outputArea.value = await postToHook(hook, inputArea.value);
        startPolling();
    } catch (err) {
        console.error(label + ' error:', err);
        outputArea.value = 'Error: ' + err.message;
        stopPolling(label + ' Failed');
    }
}

function handleSolo()   { return runHook(CONFIG.HOOKS.solo,   'Solo...');    }
function handleSubmit() { return runHook(CONFIG.HOOKS.submit, 'Running...'); }
function handlePipe()   { return runHook(CONFIG.HOOKS.pipe,   'Piping...');  }

async function handleClear() {
    try {
        statusText.innerText = 'Clearing...';
        await postToHook(CONFIG.HOOKS.clear, inputArea.value);
        inputArea.value = '';
        outputArea.value = '';
        statusText.innerText = 'Cleared';
    } catch (err) {
        console.error('Clear error:', err);
        stopPolling('Clear Failed');
    }
}

async function handleSave() {
    try {
        statusText.innerText = 'Saving...';
        outputArea.value = await postToHook(CONFIG.HOOKS.save, inputArea.value);
        statusText.innerText = 'Saved';
        loadLib();
    } catch (err) {
        console.error('Save error:', err);
        stopPolling('Save Failed');
    }
}

// --- LIBRARY ---
async function loadLib() {
    try {
        const text = await postToHook(CONFIG.HOOKS.lib, '');
        const files = text.split(/\s+/).filter(f => f.trim() !== '');

        libList.innerHTML = '';

        if (files.length === 0) {
            libList.innerHTML = '<li>No files found</li>';
            return;
        }

        files.forEach(file => {
            const li = document.createElement('li');

            const a = document.createElement('a');
            a.href = 'v.php?f=' + encodeURIComponent(file);
            a.target = '_blank';
            a.textContent = file.toLowerCase().endsWith('.txt') ? file.slice(0, -4) : file;

            const del = document.createElement('span');
            del.textContent = '[X]';
            del.className = 'delete-btn';
            del.title = 'Delete ' + file;
            del.addEventListener('click', () => handleDelete(file));

            li.appendChild(a);
            li.appendChild(del);
            libList.appendChild(li);
        });
    } catch (error) {
        console.error('Lib fetch error:', error);
        libList.innerHTML = '<li style="color:red;">Error loading lib</li>';
    }
}

async function handleDelete(filename) {
    if (!confirm('Are you sure you want to delete ' + filename + '?')) return;
    try {
        await postToHook(CONFIG.HOOKS.delete, filename);
    } catch (err) {
        console.error('Delete error:', err);
    }
    loadLib();
}

// --- FIND ---
async function handleFind() {
    findOutput.classList.add('visible');   // reveal pane (50% of right column)
    try {
        statusText.innerText = 'Finding...';
        findOutput.innerHTML = '<em>searching&hellip;</em>';

        findOutput.innerHTML = await postToHook(CONFIG.HOOKS.find, findInput.value);
        statusText.innerText = 'Find Complete';
    } catch (err) {
        console.error('Find error:', err);
        findOutput.innerHTML = '<em>Find failed: ' + err.message + '</em>';
        statusText.innerText = 'Find Failed';
    }
}
</script>
</body>
</html>

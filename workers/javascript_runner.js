'use strict';

const vm = require('node:vm');

function printable(value) {
    if (typeof value === 'string') return value;
    try {
        return JSON.stringify(value);
    } catch (_) {
        return String(value);
    }
}

function executeTest(code, requestedFunction, args, timeoutMs) {
    const output = [];
    const sandbox = {
        console: {
            log: (...values) => output.push(values.map(printable).join(' ')),
        },
    };
    const context = vm.createContext(sandbox, {
        codeGeneration: {strings: false, wasm: false},
    });

    const before = new Set(Object.keys(sandbox));
    new vm.Script(code, {filename: '<solution>'}).runInContext(context, {timeout: timeoutMs});

    let functionName = requestedFunction;
    if (functionName) {
        if (!/^[A-Za-z_$][\w$]*$/.test(functionName) || typeof sandbox[functionName] !== 'function') {
            throw new Error(`Функция ${functionName} не найдена.`);
        }
    } else {
        functionName = Object.keys(sandbox).find((key) => !before.has(key) && typeof sandbox[key] === 'function');
    }

    let result = null;
    if (functionName) {
        sandbox.__codewizeArgs = args;
        result = new vm.Script(`${functionName}(...__codewizeArgs)`).runInContext(context, {timeout: timeoutMs});
        delete sandbox.__codewizeArgs;
    }

    if (result === undefined || result === null) {
        result = output.length === 0 ? null : (output.length === 1 ? output[0] : output);
    }

    return JSON.parse(JSON.stringify(result));
}

let raw = '';
process.stdin.setEncoding('utf8');
process.stdin.on('data', (chunk) => { raw += chunk; });
process.stdin.on('end', () => {
    let payload;
    try {
        payload = JSON.parse(raw);
    } catch (error) {
        process.stdout.write(JSON.stringify({fatal_error: `Некорректные входные данные: ${error.message}`}));
        return;
    }

    const results = [];
    for (const test of payload.tests || []) {
        try {
            results.push({actual: executeTest(payload.code || '', payload.function || null, test.args || [], payload.timeout_ms || 3000)});
        } catch (error) {
            results.push({error: `${error.name}: ${error.message}`} );
        }
    }
    process.stdout.write(JSON.stringify({results}));
});

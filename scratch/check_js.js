import fs from 'fs';
import vm from 'vm';

const filePath = 'resources/views/dashboard/inbox/index.blade.php';
const content = fs.readFileSync(filePath, 'utf8');

// Simple regex to extract script tags content.
// Note: this may capture php/blade code too, so we'll replace blade directives like @isset, @else, @endisset, {{ ... }} with dummy js/comments to check JS syntax.
const scriptRegex = /<script>([\s\S]*?)<\/script>/gi;
let match;
let scriptIndex = 1;
let hasError = false;

while ((match = scriptRegex.exec(content)) !== null) {
    let jsCode = match[1];
    
    // Replace Blade echo tags inside quotes: "{{ ... }}" or '{{ ... }}'
    jsCode = jsCode.replace(/"(\{\{[\s\S]*?\}\})"/g, '"blade_echo"');
    jsCode = jsCode.replace(/'(\{\{[\s\S]*?\}\})'/g, '"blade_echo"');
    // Replace any remaining Blade echo tags
    jsCode = jsCode.replace(/\{\{[\s\S]*?\}\}/g, '0');
    
    // Replace Blade directives @isset, @else, @endisset, @auth, etc.
    jsCode = jsCode.replace(/@[a-zA-Z]+/g, '// blade directive');

    console.log(`Checking Script block #${scriptIndex}...`);
    try {
        new vm.Script(jsCode);
        console.log(`Script block #${scriptIndex} is syntactically valid.`);
    } catch (e) {
        console.error(`Syntax error in script block #${scriptIndex}:`);
        console.error(e);
        hasError = true;
    }
    scriptIndex++;
}

if (!hasError) {
    console.log("All script blocks are syntactically valid JS!");
}

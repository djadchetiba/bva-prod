const fs = require('fs');
const path = require('path');

function walk(dir) {
  fs.readdirSync(dir).forEach(file => {
    const fp = path.join(dir, file);
    if (fs.statSync(fp).isDirectory()) walk(fp);
    else if (fp.endsWith('.vue')) {
      let c = fs.readFileSync(fp, 'utf8');
      let orig = c;
      // Remove empty icon container divs
      c = c.replace(/\s*<div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none"><\/div>\s*/g, '\n');
      c = c.replace(/\s*<div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none"><\/div>\s*/g, '\n');
      // Remove !pl-10 from search inputs (icon padding no longer needed)
      c = c.replace(/!pl-10 /g, '');
      if (c !== orig) {
        fs.writeFileSync(fp, c);
        console.log('Cleaned:', fp);
      }
    }
  });
}

walk('c:/Users/hp/bvalger/bvaF/src');

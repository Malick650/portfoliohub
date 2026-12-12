import { build } from 'esbuild';
await build({
  entryPoints: ['resources/js/react/index.jsx'],
  bundle: true, minify: true, format: 'iife', target: ['es2018'],
  jsx: 'automatic', outfile: 'public/js/ph-react.js',
  define: { 'process.env.NODE_ENV': '"production"' },
});
console.log('ok');

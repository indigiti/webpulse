import test from 'node:test';
import assert from 'node:assert/strict';
import {csvCell,makeReportCsv} from '../lib/report-export.mjs';
test('CSV escaping and formula protection',()=>{
 assert.equal(csvCell('a"b'),'"a""b"');
 assert.equal(csvCell('=1+1'),"\"'=1+1\"");
 assert.equal(csvCell(' \t@SUM(1)'),"\"' \t@SUM(1)\"");
 assert.equal(csvCell(100),'"100"');
 assert.equal(makeReportCsv([['A','B'],['x','y']]),'"A","B"\r\n"x","y"\r\n');
});

import test from 'node:test';import assert from 'node:assert/strict';import {normalizeSourceUrls,engagementPresets} from '../lib/campaign.mjs';
test('source lists are independent, deduplicated reporting references',()=>assert.equal(normalizeSourceUrls('https://example.com/a\nhttps://example.com/a\nhttps://example.org/'),'https://example.com/a\nhttps://example.org/'));
test('reject invalid and credential-bearing references',()=>{for(const v of ['javascript:alert(1)','https://user@example.com/','https://example.com/?token=x','https://example.com/#x'])assert.throws(()=>normalizeSourceUrls(v));});
test('reference engagement values',()=>assert.deepEqual(engagementPresets,[5,30,60,120,180,240,300]));

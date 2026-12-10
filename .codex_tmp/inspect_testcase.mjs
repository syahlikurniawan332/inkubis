import fs from "node:fs/promises";
import {
  FileBlob,
  SpreadsheetFile,
} from "file:///C:/Program%20Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs";

const inputPath = process.argv[2] ?? "C:/Users/ASUS/Downloads/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_1.xlsx";
const outputDir = process.argv[3] ?? "C:/Users/ASUS/.codex/visualizations/2026/11/25/01a21054-b479-7963-984e-e505f20e5e08/outputs/01a21054-b479-7963-984e-e505f20e5e08/inspection";

await fs.mkdir(outputDir, { recursive: true });
const input = await FileBlob.load(inputPath);
const workbook = await SpreadsheetFile.importXlsx(input);

const sheets = [];
for (let i = 0; i < workbook.worksheets.items.length; i += 1) {
  const sheet = workbook.worksheets.getItemAt(i);
  const used = sheet.getUsedRange();
  const summary = await workbook.inspect({
    kind: "table,formula,computedStyle",
    sheetId: sheet.name,
    range: used?.address,
    maxChars: 30000,
    tableMaxRows: 250,
    tableMaxCols: 30,
    tableMaxCellChars: 300,
    options: { maxResults: 500 },
  });
  const previewPath = null;
  sheets.push({
    index: i,
    name: sheet.name,
    usedRange: used?.address ?? null,
    rowCount: used?.rowCount ?? 0,
    columnCount: used?.columnCount ?? 0,
    values: used?.values ?? [],
    formulas: used?.formulas ?? [],
    previewPath,
    inspect: summary.ndjson,
    dataValidations: sheet.dataValidations?.items?.map((item) => ({
      address: item.address,
      range: item.range?.address,
      rule: item.rule,
    })) ?? [],
    conditionalFormattings: sheet.conditionalFormattings?.items?.map((item) => ({
      address: item.address,
      range: item.range?.address,
      type: item.type,
    })) ?? [],
    dimensions: sheet.name === "Test Cases" ? {
      row4Height: sheet.getRange("A4:M4").format.rowHeight,
      row43Height: sheet.getRange("A43:M43").format.rowHeight,
      row61Height: sheet.getRange("A61:M61").format.rowHeight,
      columnWidths: Array.from({ length: 13 }, (_, col) => sheet.getCell(0, col).format.columnWidth),
    } : null,
  });
}

await fs.writeFile(`${outputDir}/workbook_inspection.json`, JSON.stringify({ sheets }, null, 2), "utf8");
console.log(JSON.stringify(sheets.map(({ index, name, usedRange, rowCount, columnCount, previewPath }) => ({ index, name, usedRange, rowCount, columnCount, previewPath })), null, 2));

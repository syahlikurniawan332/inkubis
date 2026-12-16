import fs from "node:fs/promises";
import { FileBlob, SpreadsheetFile } from "@oai/artifact-tool";

const outputPath = "D:/Belajar/BDI/inkubis-main/outputs/01a27da9-1680-7c23-87a0-7179d73386b8/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_3.xlsx";
const previewDir = "D:/Belajar/BDI/inkubis-main/.codex_tmp/workbook_test_update";
const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(outputPath));

for (const [sheetName, range] of [["Informasi", "A4:B31"], ["Ringkasan", "A3:G27"], ["Test Cases", "A58:M84"], ["Referensi", "A3:J18"]]) {
  const check = await workbook.inspect({ kind: "table", range: `${sheetName}!${range}`, include: "values,formulas", tableMaxRows: 100, tableMaxCols: 20, maxChars: 18000 });
  console.log(`--- ${sheetName} ---`);
  console.log(check.ndjson);
}
const errors = await workbook.inspect({
  kind: "match",
  searchTerm: "#REF!|#DIV/0!|#VALUE!|#NAME\\?|#N/A|#NUM!|#NULL!|#SPILL!|#CALC!",
  options: { useRegex: true, maxResults: 300 },
  summary: "final formula error scan",
});
console.log("--- formula errors ---");
console.log(errors.ndjson);

for (const [sheetName, range, fileName] of [["Ringkasan", "A1:G27", "ringkasan-v1_3.png"], ["Test Cases", "A58:M84", "test-cases-v1_3.png"]]) {
  const preview = await workbook.render({ sheetName, range, scale: 1.5, format: "png" });
  await fs.writeFile(`${previewDir}/${fileName}`, new Uint8Array(await preview.arrayBuffer()));
}

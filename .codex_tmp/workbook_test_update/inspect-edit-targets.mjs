import { FileBlob, SpreadsheetFile } from "@oai/artifact-tool";

const sourcePath = "C:/Users/ASUS/Downloads/dokumen inbis/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_2.xlsx";
const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(sourcePath));
for (const sheetName of ["Test Cases", "Ringkasan", "Informasi", "Referensi"]) {
  const sheet = workbook.worksheets.getItem(sheetName);
  console.log(`--- ${sheetName} tables ---`);
  console.log(JSON.stringify(sheet.tables.items.map((table) => ({ name: table.name, address: table.address, style: table.style, filters: table.showFilterButton }))));
}
for (const [sheetName, range] of [["Test Cases", "A68:M71"], ["Ringkasan", "A1:G24"], ["Informasi", "A4:B19"], ["Referensi", "A1:J15"]]) {
  const sheet = workbook.worksheets.getItem(sheetName);
  const target = sheet.getRange(range);
  console.log(`--- ${sheetName} ${range} values ---`);
  console.log(JSON.stringify(target.values));
  console.log(`--- ${sheetName} ${range} formulas ---`);
  console.log(JSON.stringify(target.formulas));
  console.log(`--- ${sheetName} ${range} style ---`);
  console.log((await workbook.inspect({ kind: "computedStyle", sheetId: sheetName, range, maxChars: 5000 })).ndjson);
}

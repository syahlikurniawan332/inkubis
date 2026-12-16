import { FileBlob, SpreadsheetFile } from "@oai/artifact-tool";

const sourcePath = "C:/Users/ASUS/Downloads/dokumen inbis/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_2.xlsx";
const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(sourcePath));
for (const sheetName of ["Test Cases", "Ringkasan", "Bug Log", "Referensi"]) {
  const sheet = workbook.worksheets.getItem(sheetName);
  const used = sheet.getUsedRange();
  console.log(`--- ${sheetName} ${used.address} ---`);
  console.log(JSON.stringify(used.values));
}

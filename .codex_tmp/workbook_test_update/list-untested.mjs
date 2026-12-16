import { FileBlob, SpreadsheetFile } from "@oai/artifact-tool";

const sourcePath = "C:/Users/ASUS/Downloads/dokumen inbis/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_2.xlsx";
const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(sourcePath));
const rows = workbook.worksheets.getItem("Test Cases").getRange("A4:M71").values;
for (const [index, row] of rows.entries()) {
  if (row[8] === "Belum diuji") {
    console.log(`${index + 4}\t${row[0]}\t${row[1]}\t${row[2]}`);
  }
}

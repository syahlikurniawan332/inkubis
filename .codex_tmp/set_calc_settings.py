from pathlib import Path
import os
import tempfile
import zipfile
import xml.etree.ElementTree as ET


WORKBOOK_NS = "http://schemas.openxmlformats.org/spreadsheetml/2006/main"


def update(path_value: str, output_value: str) -> None:
    path = Path(path_value)
    output_path = Path(output_value)
    with zipfile.ZipFile(path, "r") as source:
        workbook_xml = source.read("xl/workbook.xml")
        root = ET.fromstring(workbook_xml)
        calc = root.find(f"{{{WORKBOOK_NS}}}calcPr")
        if calc is None:
            calc = ET.SubElement(root, f"{{{WORKBOOK_NS}}}calcPr")
        calc.set("calcMode", "autoNoTable")
        calc.set("iterate", "1")
        calc.set("iterateCount", "100")
        calc.set("iterateDelta", "0.001")
        calc.set("fullCalcOnLoad", "1")
        calc.set("forceFullCalc", "1")
        updated_xml = ET.tostring(root, encoding="utf-8", xml_declaration=True)

        handle, temp_name = tempfile.mkstemp(suffix=".xlsx", dir=output_path.parent)
        os.close(handle)
        try:
            with zipfile.ZipFile(temp_name, "w") as target:
                for item in source.infolist():
                    data = updated_xml if item.filename == "xl/workbook.xml" else source.read(item.filename)
                    target.writestr(item, data)
            os.replace(temp_name, output_path)
        finally:
            if os.path.exists(temp_name):
                os.unlink(temp_name)


if __name__ == "__main__":
    import sys

    update(sys.argv[1], sys.argv[2])

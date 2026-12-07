"""Resume el informe JUnit y la cobertura Clover para el comentario del PR (spec 001).

Uso: python3 summarize_tests.py build/junit.xml build/coverage/clover.xml >> $GITHUB_OUTPUT
"""
import sys
import xml.etree.ElementTree as ET


def junit_summary(path):
    try:
        root = ET.parse(path).getroot()
    except (OSError, ET.ParseError):
        return "sin informe de tests"
    suite = root if root.tag == "testsuite" else root.find("testsuite")
    if suite is None:
        return "sin informe de tests"
    tests = int(suite.get("tests", 0))
    failures = int(suite.get("failures", 0))
    errors = int(suite.get("errors", 0))
    skipped = int(suite.get("skipped", 0))
    seconds = float(suite.get("time", 0))
    passed = tests - failures - errors - skipped
    return f"{passed}/{tests} correctos · {failures} fallos · {errors} errores · {skipped} omitidos · {seconds:.1f} s"


def clover_coverage(path):
    try:
        root = ET.parse(path).getroot()
    except (OSError, ET.ParseError):
        return ""
    metrics = root.find("project/metrics")
    if metrics is None:
        return ""
    total = int(metrics.get("statements", 0))
    covered = int(metrics.get("coveredstatements", 0))
    return f"{(covered / total * 100) if total else 0:.1f}"


if __name__ == "__main__":
    print(f"summary={junit_summary(sys.argv[1])}")
    print(f"coverage={clover_coverage(sys.argv[2])}")

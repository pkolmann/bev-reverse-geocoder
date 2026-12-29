import contextlib
import importlib.util
import io
from pathlib import Path
import shlex
import sys
import tempfile
import unittest
from unittest import mock


spec = importlib.util.spec_from_file_location(
    "import_bev_data", Path(__file__).with_name("import-bev-data.py")
)
import_bev_data = importlib.util.module_from_spec(spec)
with mock.patch.dict(sys.modules, {"psycopg2": mock.MagicMock()}):
    spec.loader.exec_module(import_bev_data)


class SkipCorrectionsTests(unittest.TestCase):
    def test_skip_switch_controls_corrections_and_commits_import(self):
        with tempfile.TemporaryDirectory() as directory:
            csv_file = Path(directory) / "addresses.csv"
            csv_file.write_text("header\n", encoding="utf-8")
            for skip in (False, True):
                with self.subTest(skip=skip):
                    connection = mock.Mock()
                    args = ["import-bev-data.py", "-f", str(csv_file), "-D", "2026-10-01"]
                    if skip:
                        args.append("--skip-corrections")
                    with mock.patch.object(sys, "argv", args), \
                            mock.patch.object(import_bev_data.psycopg2, "connect", return_value=connection), \
                            mock.patch.object(import_bev_data, "execute_corrections") as corrections, \
                            contextlib.redirect_stdout(io.StringIO()):
                        import_bev_data.main()

                    if skip:
                        corrections.assert_not_called()
                    else:
                        corrections.assert_called_once_with(connection.cursor.return_value)
                    connection.commit.assert_called_once()
                    connection.close.assert_called_once()
                    connection.rollback.assert_not_called()

    def test_skip_prints_ordered_psql_commands_without_password(self):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory)
            csv_file = path / "addresses.csv"
            csv_file.write_text("header\n", encoding="utf-8")
            corrections = path / "correction scripts"
            corrections.mkdir()
            first = corrections / "01-first.sql"
            second = corrections / "02-second.sql"
            first.touch()
            second.touch()
            args = ["import-bev-data.py", "-f", str(csv_file), "-D", "2026-10-01",
                    "-C", "-H", "database host", "-u", "test user", "-d", "test db",
                    "-p", "secret-password"]
            output = io.StringIO()
            with mock.patch.object(sys, "argv", args), \
                    mock.patch.object(import_bev_data.psycopg2, "connect"), \
                    mock.patch.object(import_bev_data, "CORRECTIONS_DIR", corrections), \
                    contextlib.redirect_stdout(output):
                import_bev_data.main()

            commands = [shlex.split(line) for line in output.getvalue().splitlines()
                        if line.startswith("psql ")]
            self.assertEqual(commands, [
                ["psql", "-v", "ON_ERROR_STOP=1", "-h", "database host", "-U", "test user",
                 "-d", "test db", "-f", str(first)],
                ["psql", "-v", "ON_ERROR_STOP=1", "-h", "database host", "-U", "test user",
                 "-d", "test db", "-f", str(second)],
            ])
            self.assertNotIn("secret-password", output.getvalue())


if __name__ == "__main__":
    unittest.main()

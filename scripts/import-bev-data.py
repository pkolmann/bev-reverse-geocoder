#!/usr/bin/env python3
import argparse
import psycopg2
import sys
import os.path
import csv
import shlex
from pathlib import Path
from time import perf_counter


CORRECTIONS_DIR = Path(__file__).resolve().parent / "correct-data"


def execute_corrections(cursor):
    scripts = sorted(CORRECTIONS_DIR.glob("*.sql"))
    if not scripts:
        raise FileNotFoundError("No correction SQL scripts found in %s" % CORRECTIONS_DIR)

    for index, script in enumerate(scripts, 1):
        print("[%d/%d] %s..." % (index, len(scripts), script.stem), flush=True)
        statement = script.read_text(encoding="utf-8")
        start = perf_counter()
        cursor.execute(statement)
        elapsed = perf_counter() - start
        print("  %d rows affected in %.2f seconds." % (cursor.rowcount, elapsed), flush=True)


def is_float(value):
    try:
        float(value)
        return True
    except ValueError:
        return False


def main():
    parser = argparse.ArgumentParser(description="Imports the Austrian BEV address data.",
                                     formatter_class=argparse.ArgumentDefaultsHelpFormatter)
    parser.add_argument("-H", "--hostname", dest="hostname", required=False, help="Host name or IP Address")
    parser.add_argument("-d", "--database", dest="database", default="gis", help="The name of the database")
    parser.add_argument("-t", "--table", dest="table", default="bev_addresses",
                        help="The database table to insert the data")
    parser.add_argument("-u", "--user", dest="user", required=False, help="The database user")
    parser.add_argument("-p", "--password", dest="password", required=False, help="The database password")
    parser.add_argument("-f", "--file", dest="file", required=True, help="The file to read from")
    parser.add_argument("-D", "--date", dest="date", required=True,
                        help="The date the data is from in the format '2016-10-02'.")
    parser.add_argument("-C", "--skip-corrections", action="store_true", help="Skip the data correction scripts")
    args = parser.parse_args()

    # Try to connect
    try:
        conn = psycopg2.connect(
            host=args.hostname,
            database=args.database,
            user=args.user,
            password=args.password
        )
    except Exception as e:
        print("I am unable to connect to the database (%s)." % e.message)
        sys.exit(1)

    cursor = conn.cursor()

    if os.path.isfile(args.file):
        # Insert the date
        try:
            statement = "TRUNCATE TABLE bev_date"
            cursor.execute(statement)
        except Exception as e:
            print("Unable delete old date. (Error: %s)" % e.__str__().strip())
            sys.exit(1)

        try:
            statement = "INSERT INTO bev_date VALUES(%s)"
            cursor.execute(statement, (args.date,))
        except Exception as e:
            print("Unable to insert the date. Is the format correct? (Error: %s)" % e.__str__().strip())
            sys.exit(1)

        # Drop all data
        try:
            statement = "TRUNCATE TABLE " + args.table
            cursor.execute(statement)
        except Exception as e:
            print("Could not drop table data (%s)!" % e)
            sys.exit(1)

        # Count the lines in the file
        with open(args.file) as myfile:
            total_addresses = sum(1 for line in myfile if line.rstrip('\n')) - 1

        # Iterate through the file and insert rows.
        with open(args.file) as f:
            previous_percentage = 0
            i = 0

            main_start = perf_counter()
            for line in csv.DictReader(f, quotechar='"', delimiter=";", quoting=csv.QUOTE_MINIMAL):
                # Print the percentage. Taken from https://github.com/scubbx/convert-bev-address-data-python/blob/master/convert-addresses.py
                current_percentage = round(float(i) / total_addresses * 100, 2)
                if current_percentage != previous_percentage:
                    # Draw a nice progess bar
                    sys.stdout.write("\r{} %   ".format(str(current_percentage).ljust(6)))
                    sys.stdout.write("[{}] ".format(('#' * int(current_percentage / 2)).ljust(50)))
                    sys.stdout.flush()
                    previous_percentage = current_percentage

                i += 1

                statement = f"""
                            INSERT INTO {args.table}
                            (municipality, locality, postcode, street, house_number, subaddress, house_name,
                             address_type, house_attribute, building_name, house_function,
                             gkz, okz, skz, objkz, adrcd, subcd, point, address_point
                            )
                            VALUES (%s, %s, %s, %s, %s, %s, %s, 'unknown', %s, %s, %s, %s, %s, %s, %s, %s, %s,
                                    ST_SetSRID(ST_MakePoint(%s, %s), 4326),
                                    ST_SetSRID(ST_MakePoint(%s, %s), 4326))
                            """

                # gemeinde  - 0
                # ortschaft - 1
                # plz - 2
                # strasse - 3
                # strassenzusatz - 4
                # hausnrtext - 5
                # hausnummer - 6
                # hausname - 7
                # haus_x - 8
                # haus_y - 9
                # gkz - 10
                # adress_x - 11
                # adress_y - 12
                # subadresse - 13
                # haus_bez - 14
                # adrcd - 15
                # subcd - 16
                # okz - 17
                # skz - 18
                # objkz - 19
                # strassenname_mehrdeutig - 20
                # hauseigenschaft - 21
                # hausfunktion - 22

                # Do some basic data validation.
                if len(line) == 23 and (
                        is_float(line['haus_x']) or is_float(line['adress_x'])
                ) and (
                        is_float(line['haus_y']) or is_float(line['adress_y'])
                ):
                    try:
                        # if haus_x/y is not float, use adress_x adress_y
                        if is_float(line['haus_x']) and is_float(line['haus_y']):
                            cursor.execute(
                                statement, (
                                    line['gemeinde'], line['ortschaft'], int(line['plz']), line['strasse'],
                                    line['hausnummer'], line['subadresse'], line['hausname'], line['hauseigenschaft'],
                                    line['haus_bez'], line['hausfunktion'],
                                    line['gkz'], line['okz'], line['skz'], line['objkz'], line['adrcd'], line['subcd'],
                                    line['haus_x'], line['haus_y'], line['adress_x'], line['adress_y'],
                                )
                            )
                        else:
                            cursor.execute(
                                statement, (
                                    line['gemeinde'], line['ortschaft'], int(line['plz']), line['strasse'],
                                    line['hausnummer'], line['subadresse'], line['hausname'], line['hauseigenschaft'],
                                    line['haus_bez'], line['hausfunktion'],
                                    line['gkz'], line['okz'], line['skz'], line['objkz'], line['adrcd'], line['subcd'],
                                    line['adress_x'], line['adress_y'], line['adress_x'], line['adress_y'],
                                )
                            )

                    except Exception as e:
                        print("I can't insert the row '%s'! The exception was: %s" % (line, e,))
                        conn.rollback()
                        conn.close()
                        sys.exit(1)
                else:
                    print(
                        "There is something wrong with this line: '%s'. Please check if the column count is 23 and " +
                        "the data types are correct." % line
                    )
                    sys.exit(-1)

            main_elapsed = perf_counter() - main_start
            print()
            print("  %d addresses imported in %.2f seconds." % (total_addresses, main_elapsed), flush=True)

        print()
        if args.skip_corrections:
            print("Skipping data correction scripts...")
            print()
            scripts = sorted(CORRECTIONS_DIR.glob("*.sql"))
            if not scripts:
                print("No correction SQL scripts found in %s" % CORRECTIONS_DIR)
            else:
                print("You can manually import the scripts via:")
                print(f"export PGPASSWORD='{args.password}'" if args.password else "")
            for script in scripts:
                command = ["psql", "-v", "ON_ERROR_STOP=1"]
                if args.hostname:
                    command.extend(["-h", args.hostname])
                if args.user:
                    command.extend(["-U", args.user])
                command.extend(["-d", args.database, "-f", str(script)])
                print(shlex.join(command))
        else:
            try:
                print("Executing data correction scripts.", flush=True)
                execute_corrections(cursor)
            except Exception as e:
                print("Cannot execute data corrections! The exception was: %s" % (e,))
                conn.rollback()
                conn.close()
                sys.exit(1)
    else:
        print("Unable to open the file '%s' as it does not exist." % args.file)

    # Commit all changes and close the connection.
    conn.commit()
    conn.close()


if __name__ == "__main__":
    main()

import sqlite3

conn = sqlite3.connect('database/database.sqlite')
cursor = conn.cursor()

# Get column names
cursor.execute('PRAGMA table_info(generated_contents)')
cols = cursor.fetchall()

print('=== COLUMNS IN generated_contents TABLE ===')
for col in cols:
    print(f'{col[1]} ({col[2]})')

# Check record 49 (plombier paris - successful)
print('\n=== RECORD 49 (plombier paris) ===')
cursor.execute('SELECT * FROM generated_contents WHERE id=49')
row = cursor.fetchone()
if row:
    for i, col in enumerate(cols):
        val = row[i]
        if val is not None and isinstance(val, str) and len(val) > 100:
            print(f'{col[1]}: STRING ({len(val)} chars)')
        else:
            print(f'{col[1]}: {val}')

# Check record 52 (cosmetiques tunisie - just completed)
print('\n=== RECORD 52 (cosmetiques tunisie) ===')
cursor.execute('SELECT * FROM generated_contents WHERE id=52')
row = cursor.fetchone()
if row:
    for i, col in enumerate(cols):
        val = row[i]
        if val is not None and isinstance(val, str) and len(val) > 100:
            print(f'{col[1]}: STRING ({len(val)} chars)')
        else:
            print(f'{col[1]}: {val}')

conn.close()

#!/usr/bin/env python3
"""
Import data from 'moneyrecord (2).sql' into PostgreSQL database.
Eliminates sqlite dependency and imports complete data for all entities.
"""
import os
import re
import subprocess
import sys
import uuid
from datetime import datetime

SQL_FILE = 'moneyrecord (2).sql'
TMP_SQL = '/tmp/import_postgres.sql'

def parse_tuple(s):
    s = s.strip()
    if s.startswith('('): s = s[1:]
    if s.endswith('),') or s.endswith(');'): s = s[:-2]
    elif s.endswith(')'): s = s[:-1]
    
    parts = []
    current = []
    in_str = False
    escape = False
    for ch in s:
        if escape:
            current.append(ch)
            escape = False
            continue
        if ch == '\\':
            escape = True
            current.append(ch)
            continue
        if ch == "'":
            in_str = not in_str
            current.append(ch)
            continue
        if ch == ',' and not in_str:
            parts.append(''.join(current).strip())
            current = []
            continue
        current.append(ch)
    if current:
        parts.append(''.join(current).strip())
    
    clean_parts = []
    for p in parts:
        if p == 'NULL':
            clean_parts.append(None)
        elif p.startswith("'") and p.endswith("'"):
            val = p[1:-1].replace("\\'", "'").replace('\\"', '"').replace('\\\\', '\\')
            clean_parts.append(val)
        else:
            clean_parts.append(p)
    return clean_parts

def get_table_rows(table_name):
    rows = []
    in_tbl = False
    with open(SQL_FILE, 'r', encoding='utf-8', errors='ignore') as f:
        for line in f:
            line_s = line.strip()
            if line_s.startswith(f'INSERT INTO `{table_name}`'):
                in_tbl = True
                continue
            if in_tbl:
                if line_s.startswith('('):
                    rows.append(parse_tuple(line_s))
                if line_s.endswith(';'):
                    in_tbl = False
    return rows

def generate_postgres_sql():
    print("▸ Reading tables from SQL file...")
    users_data = get_table_rows('users')
    assets_data = get_table_rows('assets')
    categories_data = get_table_rows('categories')
    transactions_data = get_table_rows('transactions')
    budgets_data = get_table_rows('user_budget_settings')
    secure_map_data = get_table_rows('secure_id_map')

    print(f"✓ Users: {len(users_data)}, Assets: {len(assets_data)}, Categories: {len(categories_data)}, Transactions: {len(transactions_data)}, Budgets: {len(budgets_data)}, Secure Maps: {len(secure_map_data)}")

    id_map = {}
    for sm in secure_map_data:
        orig_id = sm[1]
        sec_id = sm[2]
        t_name = sm[4]
        if t_name and orig_id and sec_id:
            id_map[(t_name, str(orig_id))] = sec_id

    def get_uuid(tbl, orig_id):
        orig_id_str = str(orig_id)
        if (tbl, orig_id_str) in id_map:
            return id_map[(tbl, orig_id_str)]
        gen_id = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-{tbl}-{orig_id_str}"))
        id_map[(tbl, orig_id_str)] = gen_id
        return gen_id

    def sql_str(val):
        if val is None:
            return "NULL"
        escaped = str(val).replace("'", "''")
        return f"'{escaped}'"

    def sql_num(val, default='0'):
        if val is None or val == '':
            return default
        try:
            return str(float(val))
        except:
            return default

    def sql_bool(val):
        if str(val) in ('1', 'true', 'True'):
            return "true"
        return "false"

    out = open(TMP_SQL, 'w', encoding='utf-8')
    out.write("SET statement_timeout = 0;\n")
    out.write("SET client_encoding = 'UTF8';\n")
    out.write("SET session_replication_role = 'replica';\n\n")

    # Clean existing data
    out.write("TRUNCATE TABLE transactions CASCADE;\n")
    out.write("TRUNCATE TABLE assets CASCADE;\n")
    out.write("TRUNCATE TABLE categories CASCADE;\n")
    out.write("TRUNCATE TABLE budget_settings CASCADE;\n")
    out.write("TRUNCATE TABLE contacts CASCADE;\n")
    out.write("TRUNCATE TABLE debts CASCADE;\n")
    out.write("TRUNCATE TABLE debt_payments CASCADE;\n\n")

    # Users
    out.write("-- USERS\n")
    valid_user_uuids = set()
    for u in users_data:
        uid = u[0]
        u_uuid = get_uuid('users', uid)
        valid_user_uuids.add(u_uuid)
        nama = u[1] or u[2] or 'Pengguna'
        username = u[2] or f"user_{uid}"
        email = (u[3] or f"user_{uid}@example.com").lower()
        phone = u[4] or None
        pwd = u[5] or ''
        created_at = u[6] or '2025-09-07 00:00:00'
        role = 'superadmin' if (username == 'nafiurohman' or email == 'coder.amatir@gmail.com' or str(uid) == '4') else 'user'
        
        out.write(f"INSERT INTO users (id, nama_lengkap, username, email, no_tlpn, password, email_verified_at, onboarding_completed_at, is_suspended, role, created_at, updated_at) "
                  f"VALUES ({sql_str(u_uuid)}, {sql_str(nama)}, {sql_str(username)}, {sql_str(email)}, {sql_str(phone)}, {sql_str(pwd)}, {sql_str(created_at)}, {sql_str(created_at)}, false, {sql_str(role)}, {sql_str(created_at)}, {sql_str(created_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET nama_lengkap=EXCLUDED.nama_lengkap, username=EXCLUDED.username, email=EXCLUDED.email, role=EXCLUDED.role, password=EXCLUDED.password;\n")

    # Assets
    out.write("\n-- ASSETS\n")
    for a in assets_data:
        aid = a[0]
        a_uuid = get_uuid('assets', aid)
        u_uuid = get_uuid('users', a[1])
        name = a[2] or 'Aset'
        balance = sql_num(a[3])
        atype = a[4] if a[4] in ('cash', 'bank', 'investment', 'other') else 'cash'
        disp_order = a[5] or '0'
        created_at = a[6] or '2025-09-07 00:00:00'

        out.write(f"INSERT INTO assets (id, user_id, name, balance, type, display_order, created_at, updated_at) "
                  f"VALUES ({sql_str(a_uuid)}, {sql_str(u_uuid)}, {sql_str(name)}, {balance}, {sql_str(atype)}, {disp_order}, {sql_str(created_at)}, {sql_str(created_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET name=EXCLUDED.name, balance=EXCLUDED.balance, type=EXCLUDED.type;\n")

    # Categories
    out.write("\n-- CATEGORIES\n")
    seen_cats = {}
    for c in categories_data:
        cid = c[0]
        u_uuid = get_uuid('users', c[1])
        name = (c[2] or 'Kategori').strip()
        ctype = c[3] if c[3] in ('income', 'expense') else 'expense'
        disp_order = c[4] or '0'
        created_at = c[5] or '2025-09-07 00:00:00'
        
        cat_key = (u_uuid, name.lower(), ctype)
        if cat_key in seen_cats:
            c_uuid = seen_cats[cat_key]
            id_map[('categories', str(cid))] = c_uuid
            continue
        
        c_uuid = get_uuid('categories', cid)
        seen_cats[cat_key] = c_uuid

        out.write(f"INSERT INTO categories (id, user_id, name, type, display_order, created_at, updated_at) "
                  f"VALUES ({sql_str(c_uuid)}, {sql_str(u_uuid)}, {sql_str(name)}, {sql_str(ctype)}, {disp_order}, {sql_str(created_at)}, {sql_str(created_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET name=EXCLUDED.name, type=EXCLUDED.type;\n")

    # Transactions
    out.write("\n-- TRANSACTIONS\n")
    trx_count = 0
    for t in transactions_data:
        tid = t[0]
        t_uuid = get_uuid('transactions', tid)
        u_uuid = get_uuid('users', t[1])
        ttype = t[2] if t[2] in ('income', 'expense', 'transfer') else 'expense'
        tdate = t[3] or '2025-09-07'
        amount = sql_num(t[4])
        
        cid = t[5]
        cat_uuid = None
        if cid and str(cid) != '0' and ('categories', str(cid)) in id_map:
            cat_uuid = id_map[('categories', str(cid))]
            
        aid = t[6]
        asset_uuid = get_uuid('assets', aid)
        
        to_aid = t[7]
        to_asset_uuid = None
        if to_aid and str(to_aid) != '0' and ('assets', str(to_aid)) in id_map:
            to_asset_uuid = id_map[('assets', str(to_aid))]
            
        desc = t[8] or ''
        notes = t[9] or None
        image = t[10] or None
        created_at = t[11] or '2025-09-07 00:00:00'
        updated_at = t[12] or created_at

        out.write(f"INSERT INTO transactions (id, user_id, type, date, amount, category_id, asset_id, to_asset_id, description, notes, image_path, created_at, updated_at) "
                  f"VALUES ({sql_str(t_uuid)}, {sql_str(u_uuid)}, {sql_str(ttype)}, {sql_str(tdate)}, {amount}, {sql_str(cat_uuid)}, {sql_str(asset_uuid)}, {sql_str(to_asset_uuid)}, {sql_str(desc)}, {sql_str(notes)}, {sql_str(image)}, {sql_str(created_at)}, {sql_str(updated_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET amount=EXCLUDED.amount, description=EXCLUDED.description;\n")
        trx_count += 1

    # Budget Settings
    out.write("\n-- BUDGET SETTINGS\n")
    for b in budgets_data:
        uid = b[1]
        u_uuid = get_uuid('users', uid)
        if u_uuid not in valid_user_uuids:
            continue
        b_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-budget-{uid}"))
        exp_limit_en = sql_bool(b[2])
        exp_limit = sql_num(b[3])
        inc_target_en = sql_bool(b[4])
        inc_target = sql_num(b[5])
        created_at = b[6] or '2025-09-07 00:00:00'
        updated_at = b[7] or created_at

        out.write(f"INSERT INTO budget_settings (id, user_id, expense_limit_enabled, expense_limit, income_target_enabled, income_target, created_at, updated_at) "
                  f"VALUES ({sql_str(b_uuid)}, {sql_str(u_uuid)}, {exp_limit_en}, {exp_limit}, {inc_target_en}, {inc_target}, {sql_str(created_at)}, {sql_str(updated_at)}) "
                  f"ON CONFLICT (user_id) DO UPDATE SET expense_limit=EXCLUDED.expense_limit, income_target=EXCLUDED.income_target;\n")

    # Recompute asset balances
    out.write("\n-- RECOMPUTE ASSET BALANCES\n")
    out.write("""
UPDATE assets a
SET balance = COALESCE((
    SELECT SUM(
        CASE t.type
            WHEN 'income'  THEN  t.amount
            WHEN 'expense' THEN -t.amount
            ELSE                 -t.amount
        END
    )
    FROM transactions t
    WHERE t.asset_id = a.id
), 0) + COALESCE((
    SELECT SUM(t.amount)
    FROM transactions t
    WHERE t.to_asset_id = a.id AND t.type = 'transfer'
), 0);
""")

    out.write("\nSET session_replication_role = 'origin';\n")
    out.close()
    print(f"✓ Generated {TMP_SQL} with {trx_count} transactions.")

def apply_to_postgres():
    generate_postgres_sql()
    print("▸ Applying SQL to PostgreSQL container 'moneyrecord2_postgres'...")
    cmd = "docker exec -i moneyrecord2_postgres psql -U moneyrecord_usr -d moneyrecord < " + TMP_SQL
    res = subprocess.run(cmd, shell=True)
    if res.returncode == 0:
        print("✓ All data successfully imported into PostgreSQL!")
    else:
        print("✗ Failed to import into PostgreSQL container. Returncode:", res.returncode)

if __name__ == '__main__':
    if len(sys.argv) > 1 and sys.argv[1] == '--sql-only':
        generate_postgres_sql()
    else:
        apply_to_postgres()

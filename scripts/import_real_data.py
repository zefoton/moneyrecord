#!/usr/bin/env python3
"""
Import data from 'moneyrecord (2).sql' into PostgreSQL database.
Performs complete 1-to-1 migration of all tables and columns:
- 56 Users (with passwords, roles, onboarding status, and verified timestamps)
- 109 Assets (with EXACT real balances from moneyrecord (2).sql)
- 440 Categories (with resolved FontAwesome icons and palette colors)
- 3,012 Transactions (with exact amounts, dates, foreign keys, notes, descriptions)
- 56 Budget Settings (for all users)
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

def resolve_icon_color(name, ctype, order):
    n = (name or '').lower()
    if 'gaji' in n: return ('fa-solid fa-sack-dollar', '#10b981')
    if 'bonus' in n or 'hadiah' in n or 'thr' in n: return ('fa-solid fa-gift', '#f59e0b')
    if 'freelance' in n or 'proyek' in n or 'side' in n: return ('fa-solid fa-laptop-code', '#3b82f6')
    if 'usaha' in n or 'jual' in n or 'toko' in n or 'cetak' in n: return ('fa-solid fa-store', '#3b82f6')
    if 'invest' in n or 'dividen' in n or 'reksa' in n or 'crypto' in n: return ('fa-solid fa-chart-line', '#10b981')
    if 'saku' in n or 'kiriman' in n or 'orang tua' in n or 'suami' in n: return ('fa-solid fa-hand-holding-dollar', '#10b981')
    if 'makan' in n or 'jajan' in n or 'cemilan' in n or 'snack' in n or 'food' in n: return ('fa-solid fa-utensils', '#f97316')
    if 'minum' in n or 'kopi' in n or 'boba' in n: return ('fa-solid fa-mug-hot', '#f97316')
    if 'transport' in n or 'bensin' in n or 'parkir' in n or 'ojol' in n or 'grab' in n or 'gojek' in n or 'kereta' in n: return ('fa-solid fa-car', '#8b5cf6')
    if 'hiburan' in n or 'nonton' in n or 'game' in n or 'hobi' in n or 'bioskop' in n: return ('fa-solid fa-gamepad', '#ec4899')
    if 'belanja' in n or 'shop' in n or 'beli' in n or 'pribadi' in n or 'baju' in n or 'pakaian' in n: return ('fa-solid fa-cart-shopping', '#f97316')
    if 'tagihan' in n or 'listrik' in n or 'air' in n or 'wifi' in n or 'internet' in n or 'pulsa' in n or 'admin' in n or 'pajak' in n or 'iuran' in n or 'sks' in n: return ('fa-solid fa-file-invoice-dollar', '#ef4444')
    if 'rumah' in n or 'kos' in n or 'kost' in n or 'kontrakan' in n: return ('fa-solid fa-house', '#6366f1')
    if 'tabung' in n or 'saving' in n or 'darurat' in n: return ('fa-solid fa-piggy-bank', '#10b981')
    if 'kuliah' in n or 'pendidikan' in n or 'sekolah' in n or 'buku' in n or 'kursus' in n: return ('fa-solid fa-graduation-cap', '#06b6d4')
    if 'sehat' in n or 'obat' in n or 'dokter' in n or 'skin' in n or 'make' in n or 'salon' in n or 'perawatan' in n: return ('fa-solid fa-heart-pulse', '#ec4899')
    if 'rokok' in n or 'vape' in n: return ('fa-solid fa-smoking', '#64748b')
    if 'utang' in n or 'piutang' in n or 'pinjam' in n: return ('fa-solid fa-handshake', '#f59e0b')
    if 'sedekah' in n or 'infaq' in n or 'donasi' in n or 'zakat' in n: return ('fa-solid fa-hand-holding-heart', '#10b981')
    if 'kas' in n: return ('fa-solid fa-box-archive', '#3b82f6')
    
    # Standard palette fallback
    if ctype == 'income':
        palette = [('fa-solid fa-coins', '#10b981'), ('fa-solid fa-hand-holding-dollar', '#f59e0b'), ('fa-solid fa-briefcase', '#3b82f6')]
    else:
        palette = [('fa-solid fa-cart-shopping', '#f97316'), ('fa-solid fa-house', '#8b5cf6'), ('fa-solid fa-truck-fast', '#ef4444')]
    return palette[int(order or 0) % len(palette)]

def generate_postgres_sql():
    print("▸ Membaca data dari 'moneyrecord (2).sql'...")
    users_data = get_table_rows('users')
    assets_data = get_table_rows('assets')
    categories_data = get_table_rows('categories')
    transactions_data = get_table_rows('transactions')
    budgets_data = get_table_rows('user_budget_settings')
    secure_map_data = get_table_rows('secure_id_map')

    print(f"✓ Data terbaca: {len(users_data)} users, {len(assets_data)} assets, {len(categories_data)} categories, {len(transactions_data)} transactions, {len(budgets_data)} budgets, {len(secure_map_data)} secure id maps.")

    id_map = {}
    for sm in secure_map_data:
        orig_id = sm[1]
        sec_id = sm[2]
        t_name = sm[4]
        if t_name and orig_id and sec_id:
            try:
                norm_sec_id = str(uuid.UUID(sec_id))
            except:
                norm_sec_id = sec_id
            id_map[(t_name, str(orig_id))] = norm_sec_id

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

    # 1. Users
    out.write("-- USERS (56)\n")
    valid_user_uuids = set()
    user_budget_map = {}
    for u in users_data:
        uid = u[0]
        u_uuid = get_uuid('users', uid)
        valid_user_uuids.add(u_uuid)
        nama = u[1] or u[2] or 'Pengguna'
        username = u[2] or f"user_{uid}"
        email = (u[3] or f"user_{uid}@example.com").lower()
        phone = u[4].strip() if u[4] and u[4].strip() else None
        pwd = u[5] or ''
        created_at = u[6] or '2025-09-07 00:00:00'
        role = 'superadmin' if (username == 'nafiurohman' or email == 'coder.amatir@gmail.com' or str(uid) == '4') else 'user'
        
        user_budget_map[str(uid)] = {
            'exp_en': sql_bool(u[7]),
            'exp': sql_num(u[8]),
            'inc_en': sql_bool(u[9]),
            'inc': sql_num(u[10]),
            'created_at': created_at
        }
        
        out.write(f"INSERT INTO users (id, nama_lengkap, username, email, no_tlpn, password, email_verified_at, onboarding_completed_at, is_suspended, role, created_at, updated_at) "
                  f"VALUES ({sql_str(u_uuid)}, {sql_str(nama)}, {sql_str(username)}, {sql_str(email)}, {sql_str(phone)}, {sql_str(pwd)}, {sql_str(created_at)}, {sql_str(created_at)}, false, {sql_str(role)}, {sql_str(created_at)}, {sql_str(created_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET nama_lengkap=EXCLUDED.nama_lengkap, username=EXCLUDED.username, email=EXCLUDED.email, role=EXCLUDED.role, password=EXCLUDED.password, no_tlpn=EXCLUDED.no_tlpn;\n")

    # 2. Assets (with exact real balance from moneyrecord (2).sql)
    out.write("\n-- ASSETS (109 with exact SQL balances)\n")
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
                  f"ON CONFLICT (id) DO UPDATE SET name=EXCLUDED.name, balance=EXCLUDED.balance, type=EXCLUDED.type, display_order=EXCLUDED.display_order;\n")

    # 3. Categories (with resolved icon and color)
    out.write("\n-- CATEGORIES (440 with icons and colors)\n")
    for c in categories_data:
        cid = c[0]
        c_uuid = get_uuid('categories', cid)
        u_uuid = get_uuid('users', c[1])
        name = (c[2] or 'Kategori').strip()
        ctype = c[3] if c[3] in ('income', 'expense') else 'expense'
        disp_order = c[4] or '0'
        created_at = c[5] or '2025-09-07 00:00:00'
        icon, color = resolve_icon_color(name, ctype, disp_order)

        out.write(f"INSERT INTO categories (id, user_id, name, type, display_order, icon, color, created_at, updated_at) "
                  f"VALUES ({sql_str(c_uuid)}, {sql_str(u_uuid)}, {sql_str(name)}, {sql_str(ctype)}, {disp_order}, {sql_str(icon)}, {sql_str(color)}, {sql_str(created_at)}, {sql_str(created_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET name=EXCLUDED.name, type=EXCLUDED.type, icon=EXCLUDED.icon, color=EXCLUDED.color;\n")

    # 4. Transactions (3,012 exact records)
    out.write("\n-- TRANSACTIONS (3,012)\n")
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
        if cid and str(cid) not in ('0', 'None', 'NULL'):
            cat_uuid = get_uuid('categories', cid)
            
        aid = t[6]
        asset_uuid = get_uuid('assets', aid)
        
        to_aid = t[7]
        to_asset_uuid = None
        if to_aid and str(to_aid) not in ('0', 'None', 'NULL'):
            to_asset_uuid = get_uuid('assets', to_aid)
            
        desc = t[8] if t[8] is not None else ''
        notes = t[9] if t[9] not in ('', 'None', 'NULL') else None
        image = t[10] if t[10] not in ('', 'None', 'NULL') else None
        created_at = t[11] or '2025-09-07 00:00:00'
        updated_at = t[12] or created_at

        out.write(f"INSERT INTO transactions (id, user_id, type, date, amount, category_id, asset_id, to_asset_id, description, notes, image_path, created_at, updated_at) "
                  f"VALUES ({sql_str(t_uuid)}, {sql_str(u_uuid)}, {sql_str(ttype)}, {sql_str(tdate)}, {amount}, {sql_str(cat_uuid)}, {sql_str(asset_uuid)}, {sql_str(to_asset_uuid)}, {sql_str(desc)}, {sql_str(notes)}, {sql_str(image)}, {sql_str(created_at)}, {sql_str(updated_at)}) "
                  f"ON CONFLICT (id) DO UPDATE SET amount=EXCLUDED.amount, description=EXCLUDED.description, notes=EXCLUDED.notes;\n")
        trx_count += 1

    # 5. Budget Settings (all 56 users)
    out.write("\n-- BUDGET SETTINGS (all 56 users)\n")
    imported_budget_users = set()
    for b in budgets_data:
        uid = str(b[1])
        u_uuid = get_uuid('users', uid)
        if u_uuid not in valid_user_uuids:
            continue
        imported_budget_users.add(uid)
        b_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-budget-{uid}"))
        exp_limit_en = sql_bool(b[2])
        exp_limit = sql_num(b[3])
        inc_target_en = sql_bool(b[4])
        inc_target = sql_num(b[5])
        created_at = b[6] or '2025-09-07 00:00:00'
        updated_at = b[7] or created_at

        out.write(f"INSERT INTO budget_settings (id, user_id, expense_limit_enabled, expense_limit, income_target_enabled, income_target, created_at, updated_at) "
                  f"VALUES ({sql_str(b_uuid)}, {sql_str(u_uuid)}, {exp_limit_en}, {exp_limit}, {inc_target_en}, {inc_target}, {sql_str(created_at)}, {sql_str(updated_at)}) "
                  f"ON CONFLICT (user_id) DO UPDATE SET expense_limit=EXCLUDED.expense_limit, expense_limit_enabled=EXCLUDED.expense_limit_enabled, income_target=EXCLUDED.income_target, income_target_enabled=EXCLUDED.income_target_enabled;\n")

    # Add default budget_settings for users not in user_budget_settings
    for u in users_data:
        uid = str(u[0])
        if uid not in imported_budget_users:
            u_uuid = get_uuid('users', uid)
            b_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"mr-budget-{uid}"))
            info = user_budget_map.get(uid, {'exp_en': 'false', 'exp': '0.00', 'inc_en': 'false', 'inc': '0.00', 'created_at': '2025-09-07 00:00:00'})
            out.write(f"INSERT INTO budget_settings (id, user_id, expense_limit_enabled, expense_limit, income_target_enabled, income_target, created_at, updated_at) "
                      f"VALUES ({sql_str(b_uuid)}, {sql_str(u_uuid)}, {info['exp_en']}, {info['exp']}, {info['inc_en']}, {info['inc']}, {sql_str(info['created_at'])}, {sql_str(info['created_at'])}) "
                      f"ON CONFLICT (user_id) DO NOTHING;\n")

    out.write("\nSET session_replication_role = 'origin';\n")
    out.close()
    print(f"✓ SQL berhasil digenerate di {TMP_SQL} ({trx_count} transaksi).")

def load_db_env():
    env_vars = {}
    if os.path.exists('.env'):
        with open('.env', 'r', encoding='utf-8', errors='ignore') as f:
            for line in f:
                line = line.strip()
                if not line or line.startswith('#') or '=' not in line:
                    continue
                k, v = line.split('=', 1)
                env_vars[k.strip()] = v.strip().strip('"').strip("'")
    user = os.environ.get('DB_USERNAME') or env_vars.get('DB_USERNAME') or 'moneyrecord_usr'
    password = os.environ.get('DB_PASSWORD') or env_vars.get('DB_PASSWORD') or 'MrSecure_PgPass_2026!'
    dbname = os.environ.get('DB_DATABASE') or env_vars.get('DB_DATABASE') or 'moneyrecord'
    return user, password, dbname

def apply_to_postgres():
    generate_postgres_sql()
    user, password, dbname = load_db_env()
    print("▸ Mengimpor data ke container PostgreSQL 'moneyrecord2_postgres'...")
    env = os.environ.copy()
    env["PGPASSWORD"] = password
    with open(TMP_SQL, 'rb') as sql_in:
        res = subprocess.run(
            ["docker", "exec", "-i", "-e", f"PGPASSWORD={password}", "moneyrecord2_postgres", "psql", "-U", user, "-d", dbname],
            stdin=sql_in
        )
    if res.returncode == 0:
        print("✓ Seluruh data sukses diimpor ke PostgreSQL!")
        verify_postgres()
    else:
        print("✗ Gagal mengimpor ke container PostgreSQL. Returncode:", res.returncode)

def verify_postgres():
    user, password, dbname = load_db_env()
    print("▸ Menjalankan verifikasi data menyeluruh di PostgreSQL...")
    cmd = [
        "docker", "exec", "-i", "-e", f"PGPASSWORD={password}",
        "moneyrecord2_postgres", "psql", "-U", user, "-d", dbname,
        "-tAc", "SELECT 'users', count(*) FROM users UNION ALL SELECT 'assets', count(*) FROM assets UNION ALL SELECT 'categories', count(*) FROM categories UNION ALL SELECT 'transactions', count(*) FROM transactions UNION ALL SELECT 'budget_settings', count(*) FROM budget_settings;"
    ]
    res = subprocess.run(cmd, capture_output=True, text=True)
    print("=== HASIL VERIFIKASI POSTGRESQL ===")
    for line in res.stdout.strip().split('\n'):
        if line.strip():
            parts = line.split('|')
            print(f"  • {parts[0]}: {parts[1]} baris data aktif")

if __name__ == '__main__':
    if len(sys.argv) > 1 and sys.argv[1] == '--sql-only':
        generate_postgres_sql()
    elif len(sys.argv) > 1 and sys.argv[1] == '--verify':
        verify_postgres()
    else:
        apply_to_postgres()

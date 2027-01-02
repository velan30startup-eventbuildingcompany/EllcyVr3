begin;
create table if not exists public.ellcy_customers (
    id integer generated always as identity primary key,
    google_sub text not null unique, email text not null unique,
    name text not null, phone text not null, status text not null default 'active',
    created_at timestamptz not null default now()
);
create table if not exists public.ellcy_sessions (
    token_hash text primary key, user_id integer not null references public.ellcy_customers(id) on delete cascade,
    expires_at bigint not null
);
create table if not exists public.ellcy_bookings (
    id integer generated always as identity primary key,
    order_ref text not null unique, user_id integer not null references public.ellcy_customers(id),
    details jsonb not null, status text not null default 'pending', created_at timestamptz not null default now()
);
create index if not exists ellcy_booking_customer on public.ellcy_bookings(user_id,created_at desc);
create index if not exists ellcy_session_expiry on public.ellcy_sessions(expires_at);
alter table public.ellcy_customers enable row level security;
alter table public.ellcy_sessions enable row level security;
alter table public.ellcy_bookings enable row level security;
revoke all on public.ellcy_customers, public.ellcy_sessions, public.ellcy_bookings from anon, authenticated, public;
grant select,insert,update on public.ellcy_customers, public.ellcy_bookings to service_role;
grant select,insert,delete on public.ellcy_sessions to service_role;
commit;

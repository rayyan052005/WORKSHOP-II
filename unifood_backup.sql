--
-- PostgreSQL database dump
--


-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.promos DROP CONSTRAINT IF EXISTS promos_seller_id_fkey;
ALTER TABLE IF EXISTS ONLY public.promo_items DROP CONSTRAINT IF EXISTS promo_items_promo_id_fkey;
ALTER TABLE IF EXISTS ONLY public.promo_items DROP CONSTRAINT IF EXISTS promo_items_menu_item_id_fkey;
ALTER TABLE IF EXISTS ONLY public.orders DROP CONSTRAINT IF EXISTS orders_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.orders DROP CONSTRAINT IF EXISTS orders_seller_id_fkey;
ALTER TABLE IF EXISTS ONLY public.order_items DROP CONSTRAINT IF EXISTS order_items_order_id_fkey;
ALTER TABLE IF EXISTS ONLY public.order_items DROP CONSTRAINT IF EXISTS order_items_menu_item_id_fkey;
ALTER TABLE IF EXISTS ONLY public.menu_items DROP CONSTRAINT IF EXISTS menu_items_seller_id_fkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_menu_item_id_fkey;
ALTER TABLE IF EXISTS ONLY public.wallets DROP CONSTRAINT IF EXISTS wallets_pkey;
ALTER TABLE IF EXISTS ONLY public.wallet_transactions DROP CONSTRAINT IF EXISTS wallet_transactions_pkey;
ALTER TABLE IF EXISTS ONLY public.vendor_payouts DROP CONSTRAINT IF EXISTS vendor_payouts_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_username_key;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_email_key;
ALTER TABLE IF EXISTS ONLY public.user_profiles DROP CONSTRAINT IF EXISTS user_profiles_pkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS unique_user_favorite;
ALTER TABLE IF EXISTS ONLY public.sync_outbox DROP CONSTRAINT IF EXISTS sync_outbox_pkey;
ALTER TABLE IF EXISTS ONLY public.sync_logs DROP CONSTRAINT IF EXISTS sync_logs_pkey;
ALTER TABLE IF EXISTS ONLY public.sellers DROP CONSTRAINT IF EXISTS sellers_pkey;
ALTER TABLE IF EXISTS ONLY public.sellers DROP CONSTRAINT IF EXISTS sellers_email_key;
ALTER TABLE IF EXISTS ONLY public.riders DROP CONSTRAINT IF EXISTS riders_pkey;
ALTER TABLE IF EXISTS ONLY public.riders DROP CONSTRAINT IF EXISTS riders_email_key;
ALTER TABLE IF EXISTS ONLY public.reviews DROP CONSTRAINT IF EXISTS reviews_pkey;
ALTER TABLE IF EXISTS ONLY public.promos DROP CONSTRAINT IF EXISTS promos_pkey;
ALTER TABLE IF EXISTS ONLY public.promo_items DROP CONSTRAINT IF EXISTS promo_items_pkey;
ALTER TABLE IF EXISTS ONLY public.orders DROP CONSTRAINT IF EXISTS orders_pkey;
ALTER TABLE IF EXISTS ONLY public.orders DROP CONSTRAINT IF EXISTS orders_order_code_key;
ALTER TABLE IF EXISTS ONLY public.order_messages DROP CONSTRAINT IF EXISTS order_messages_pkey;
ALTER TABLE IF EXISTS ONLY public.order_items DROP CONSTRAINT IF EXISTS order_items_pkey;
ALTER TABLE IF EXISTS ONLY public.menu_items DROP CONSTRAINT IF EXISTS menu_items_pkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_pkey;
ALTER TABLE IF EXISTS ONLY public.email_verifications DROP CONSTRAINT IF EXISTS email_verifications_pkey;
ALTER TABLE IF EXISTS ONLY public.admins DROP CONSTRAINT IF EXISTS admins_username_key;
ALTER TABLE IF EXISTS ONLY public.admins DROP CONSTRAINT IF EXISTS admins_pkey;
ALTER TABLE IF EXISTS ONLY public.admins DROP CONSTRAINT IF EXISTS admins_email_key;
ALTER TABLE IF EXISTS public.wallet_transactions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.vendor_payouts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.sync_outbox ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.sync_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.sellers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.riders ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.orders ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.order_messages ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.order_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.menu_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.favorites ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.email_verifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.admins ALTER COLUMN id DROP DEFAULT;
DROP TABLE IF EXISTS public.wallets;
DROP SEQUENCE IF EXISTS public.wallet_transactions_id_seq;
DROP TABLE IF EXISTS public.wallet_transactions;
DROP SEQUENCE IF EXISTS public.vendor_payouts_id_seq;
DROP TABLE IF EXISTS public.vendor_payouts;
DROP SEQUENCE IF EXISTS public.users_id_seq;
DROP TABLE IF EXISTS public.users;
DROP TABLE IF EXISTS public.user_profiles;
DROP SEQUENCE IF EXISTS public.sync_outbox_id_seq;
DROP TABLE IF EXISTS public.sync_outbox;
DROP SEQUENCE IF EXISTS public.sync_logs_id_seq;
DROP TABLE IF EXISTS public.sync_logs;
DROP SEQUENCE IF EXISTS public.sellers_id_seq;
DROP TABLE IF EXISTS public.sellers;
DROP SEQUENCE IF EXISTS public.riders_id_seq;
DROP TABLE IF EXISTS public.riders;
DROP SEQUENCE IF EXISTS public.reviews_id_seq;
DROP TABLE IF EXISTS public.reviews;
DROP TABLE IF EXISTS public.promos;
DROP TABLE IF EXISTS public.promo_items;
DROP SEQUENCE IF EXISTS public.orders_id_seq;
DROP TABLE IF EXISTS public.orders;
DROP SEQUENCE IF EXISTS public.order_messages_id_seq;
DROP TABLE IF EXISTS public.order_messages;
DROP SEQUENCE IF EXISTS public.order_items_id_seq;
DROP TABLE IF EXISTS public.order_items;
DROP SEQUENCE IF EXISTS public.menu_items_id_seq;
DROP TABLE IF EXISTS public.menu_items;
DROP SEQUENCE IF EXISTS public.favorites_id_seq;
DROP TABLE IF EXISTS public.favorites;
DROP SEQUENCE IF EXISTS public.email_verifications_id_seq;
DROP TABLE IF EXISTS public.email_verifications;
DROP SEQUENCE IF EXISTS public.admins_id_seq;
DROP TABLE IF EXISTS public.admins;
SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: admins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.admins (
    id integer NOT NULL,
    username character varying(100) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    phone character varying(30),
    avatar_url text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: admins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.admins_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: admins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.admins_id_seq OWNED BY public.admins.id;


--
-- Name: email_verifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.email_verifications (
    id integer NOT NULL,
    email character varying(150),
    otp_code character varying(10),
    verified boolean DEFAULT false,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: email_verifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.email_verifications_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: email_verifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.email_verifications_id_seq OWNED BY public.email_verifications.id;


--
-- Name: favorites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.favorites (
    id integer NOT NULL,
    user_id integer,
    menu_item_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: favorites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.favorites_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: favorites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.favorites_id_seq OWNED BY public.favorites.id;


--
-- Name: menu_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu_items (
    id integer NOT NULL,
    seller_id integer,
    name character varying(150) NOT NULL,
    category character varying(50) DEFAULT 'local'::character varying,
    price numeric(10,2) NOT NULL,
    prep_mins integer DEFAULT 8,
    badge character varying(50),
    description text,
    is_available boolean DEFAULT true,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    stock_quantity integer DEFAULT 50,
    image_url text,
    addons_json text DEFAULT '[]'::text NOT NULL
);


--
-- Name: menu_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.menu_items_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: menu_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.menu_items_id_seq OWNED BY public.menu_items.id;


--
-- Name: order_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_items (
    id integer NOT NULL,
    order_id integer,
    menu_item_id integer,
    item_name character varying(150) NOT NULL,
    quantity integer DEFAULT 1,
    unit_price numeric(10,2) NOT NULL,
    special_notes character varying(255)
);


--
-- Name: order_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.order_items_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: order_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.order_items_id_seq OWNED BY public.order_items.id;


--
-- Name: order_messages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_messages (
    id integer NOT NULL,
    order_code character varying(50) NOT NULL,
    sender_role character varying(30) NOT NULL,
    sender_name character varying(150) NOT NULL,
    message text NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: order_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.order_messages_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: order_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.order_messages_id_seq OWNED BY public.order_messages.id;


--
-- Name: orders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.orders (
    id integer NOT NULL,
    order_code character varying(20) NOT NULL,
    user_id integer,
    seller_id integer,
    order_type character varying(20) DEFAULT 'pickup'::character varying,
    delivery_spot character varying(100),
    delivery_note text,
    total_amount numeric(10,2) NOT NULL,
    status character varying(30) DEFAULT 'received'::character varying,
    payment_method character varying(50) DEFAULT 'DuitNow QR'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    rider_id integer,
    delivery_fee numeric(5,2) DEFAULT 2.00,
    customer_name character varying(150),
    items_summary text,
    stall_label character varying(150),
    platform_commission numeric(10,2) DEFAULT 0.00 NOT NULL,
    commission_charged boolean DEFAULT false NOT NULL,
    reject_reason text
);


--
-- Name: orders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.orders_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.orders_id_seq OWNED BY public.orders.id;


--
-- Name: promo_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.promo_items (
    promo_id character varying(20) NOT NULL,
    menu_item_id integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: promos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.promos (
    promo_id character varying(20) NOT NULL,
    seller_id integer NOT NULL,
    promo_name character varying(100) NOT NULL,
    discount_value numeric(6,2) DEFAULT 0.00 NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    is_active boolean DEFAULT true,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: reviews; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reviews (
    id integer NOT NULL,
    order_code character varying(50),
    user_id integer,
    reviewer_name character varying(150) NOT NULL,
    target_type character varying(20) NOT NULL,
    target_id integer NOT NULL,
    target_name character varying(150),
    rating integer NOT NULL,
    comment text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    vendor_reply text,
    vendor_replied_at timestamp without time zone,
    CONSTRAINT reviews_rating_check CHECK (((rating >= 1) AND (rating <= 5)))
);


--
-- Name: reviews_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reviews_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reviews_id_seq OWNED BY public.reviews.id;


--
-- Name: riders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riders (
    id integer NOT NULL,
    user_id integer,
    rider_name character varying(100) NOT NULL,
    email character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    phone character varying(30),
    vehicle_type character varying(50) DEFAULT 'Motorcycle (Honda EX5)'::character varying,
    vehicle_plate character varying(20) DEFAULT 'MCL 4821'::character varying,
    is_online boolean DEFAULT true,
    current_zone character varying(100) DEFAULT 'Main Campus'::character varying,
    total_delivered integer DEFAULT 18,
    earnings_today numeric(6,2) DEFAULT 36.00,
    rating numeric(3,2) DEFAULT 4.90,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    avatar_url text
);


--
-- Name: riders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.riders_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: riders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.riders_id_seq OWNED BY public.riders.id;


--
-- Name: sellers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sellers (
    id integer NOT NULL,
    stall_name character varying(120) NOT NULL,
    owner_name character varying(120) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    phone character varying(30),
    campus_location character varying(120) DEFAULT 'Cafe Abang Mirul'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    is_open boolean DEFAULT true,
    operating_hours character varying(100) DEFAULT '7:30 AM - 6:30 PM'::character varying,
    avatar_url text,
    prep_offset_mins integer DEFAULT 0 NOT NULL,
    opening_time character varying(10) DEFAULT '08:00'::character varying NOT NULL,
    closing_time character varying(10) DEFAULT '22:00'::character varying NOT NULL,
    auto_schedule boolean DEFAULT false NOT NULL
);


--
-- Name: sellers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sellers_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sellers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sellers_id_seq OWNED BY public.sellers.id;


--
-- Name: sync_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sync_logs (
    id integer NOT NULL,
    node_key character varying(60) NOT NULL,
    direction character varying(16) DEFAULT 'push'::character varying NOT NULL,
    status character varying(20) NOT NULL,
    synced_summary text,
    error_message text,
    latency_ms integer DEFAULT 0 NOT NULL,
    triggered_by character varying(60) DEFAULT 'system'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: sync_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sync_logs_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sync_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sync_logs_id_seq OWNED BY public.sync_logs.id;


--
-- Name: sync_outbox; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sync_outbox (
    id integer NOT NULL,
    node_key character varying(60) NOT NULL,
    event_type character varying(60) NOT NULL,
    payload_summary text,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    attempts integer DEFAULT 1 NOT NULL,
    last_error text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    synced_at timestamp without time zone
);


--
-- Name: sync_outbox_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sync_outbox_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sync_outbox_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sync_outbox_id_seq OWNED BY public.sync_outbox.id;


--
-- Name: user_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_profiles (
    profile_key character varying(120) NOT NULL,
    full_name character varying(150) NOT NULL,
    email character varying(150),
    phone character varying(50),
    stall_name character varying(150),
    campus_location character varying(150),
    vehicle_info character varying(150),
    avatar_url text,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id integer NOT NULL,
    username character varying(100) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'Student'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    matric_number character varying(30),
    phone character varying(30),
    avatar_url text
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: vendor_payouts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vendor_payouts (
    id integer NOT NULL,
    seller_id integer NOT NULL,
    stall_name character varying(150) NOT NULL,
    amount numeric(10,2) NOT NULL,
    bank_name character varying(80) NOT NULL,
    account_number character varying(60) NOT NULL,
    account_holder character varying(150) NOT NULL,
    status character varying(30) DEFAULT 'pending'::character varying NOT NULL,
    admin_note text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    processed_at timestamp without time zone
);


--
-- Name: vendor_payouts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vendor_payouts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vendor_payouts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vendor_payouts_id_seq OWNED BY public.vendor_payouts.id;


--
-- Name: wallet_transactions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.wallet_transactions (
    id integer NOT NULL,
    wallet_key character varying(120) NOT NULL,
    tx_type character varying(40) NOT NULL,
    amount numeric(10,2) NOT NULL,
    description text NOT NULL,
    order_code character varying(50),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: wallet_transactions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.wallet_transactions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: wallet_transactions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.wallet_transactions_id_seq OWNED BY public.wallet_transactions.id;


--
-- Name: wallets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.wallets (
    wallet_key character varying(120) NOT NULL,
    owner_name character varying(150) NOT NULL,
    role_type character varying(40) NOT NULL,
    balance numeric(10,2) DEFAULT 0.00 NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: admins id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admins ALTER COLUMN id SET DEFAULT nextval('public.admins_id_seq'::regclass);


--
-- Name: email_verifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.email_verifications ALTER COLUMN id SET DEFAULT nextval('public.email_verifications_id_seq'::regclass);


--
-- Name: favorites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites ALTER COLUMN id SET DEFAULT nextval('public.favorites_id_seq'::regclass);


--
-- Name: menu_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_items ALTER COLUMN id SET DEFAULT nextval('public.menu_items_id_seq'::regclass);


--
-- Name: order_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_items ALTER COLUMN id SET DEFAULT nextval('public.order_items_id_seq'::regclass);


--
-- Name: order_messages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_messages ALTER COLUMN id SET DEFAULT nextval('public.order_messages_id_seq'::regclass);


--
-- Name: orders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders ALTER COLUMN id SET DEFAULT nextval('public.orders_id_seq'::regclass);


--
-- Name: reviews id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews ALTER COLUMN id SET DEFAULT nextval('public.reviews_id_seq'::regclass);


--
-- Name: riders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riders ALTER COLUMN id SET DEFAULT nextval('public.riders_id_seq'::regclass);


--
-- Name: sellers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sellers ALTER COLUMN id SET DEFAULT nextval('public.sellers_id_seq'::regclass);


--
-- Name: sync_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_logs ALTER COLUMN id SET DEFAULT nextval('public.sync_logs_id_seq'::regclass);


--
-- Name: sync_outbox id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_outbox ALTER COLUMN id SET DEFAULT nextval('public.sync_outbox_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: vendor_payouts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_payouts ALTER COLUMN id SET DEFAULT nextval('public.vendor_payouts_id_seq'::regclass);


--
-- Name: wallet_transactions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wallet_transactions ALTER COLUMN id SET DEFAULT nextval('public.wallet_transactions_id_seq'::regclass);


--
-- Data for Name: admins; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.admins (id, username, email, password_hash, full_name, phone, avatar_url, created_at) FROM stdin;
14	admin	admin@unifood.edu	$2y$10$O7PTb0bGR2ZjJqIn8rBg9epCVi.5pFefyjIviCVRmY7eKlYyMISBe	Super Admin (UniFood)	010-0000001	\N	2026-12-11 00:52:20.383321
\.


--
-- Data for Name: email_verifications; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.email_verifications (id, email, otp_code, verified, created_at) FROM stdin;
4	uchihabossku@gmail.com	687694	t	2026-11-28 19:44:07.755985
6	anaksungai56@gmail.com	999385	t	2026-11-28 20:02:51.848834
7	puteridlin@gmail.com	687966	t	2026-11-30 11:00:18.623538
8	useralin793@gmail.com	479002	t	2026-12-20 16:35:33.833703
9	useralin793@gmail.com	907141	t	2026-12-20 16:35:39.214889
10	sarahguine87@gmail.com	360278	t	2026-12-20 16:40:34.005712
11	minimanimo459@gmail.com	581779	t	2026-12-20 16:53:38.427037
\.


--
-- Data for Name: favorites; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.favorites (id, user_id, menu_item_id, created_at) FROM stdin;
\.


--
-- Data for Name: menu_items; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.menu_items (id, seller_id, name, category, price, prep_mins, badge, description, is_available, created_at, stock_quantity, image_url, addons_json) FROM stdin;
30	6	Spicy Chicken McDeluxe	western	16.50	8	BESTSELLER	Crispy spicy chicken thigh fillet with fresh lettuce and creamy sauce in a toasted cornmeal bun.	t	2026-12-29 18:17:58.708056	60	uploads/dish_30_mcd_spicy_chicken_mcdeluxe.jpg	[{"name":"Add Cheese Slice","price":1.5},{"name":"Upgrade to Set (Fries + Drink)","price":5.5},{"name":"No Mayo","price":0}]
7	1	Crispy Ayam Gunting Spicy XXL	snacks	8.90	6	SPECIAL	Super crispy XXL fried chicken with spicy pepper seasoning	t	2026-11-24 00:11:07.514012	45	https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=500	[]
2	1	Wok-Hei Penang Char Kuey Teow	local	7.90	7	HOT FROM WOK	Smoky flat rice noodles stir-fried with prawns, chives, bean sprouts & egg.	t	2026-11-23 23:57:31.087217	50	uploads/dish_2_char_kuey_teow.jpg	[]
4	2	Teriyaki Chicken Harvest Bowl	healthy	11.90	10	FEEL-GOOD FOOD	Warm brown rice, charred broccoli, edamame, soft egg & sesame glaze.	t	2026-11-23 23:57:31.087217	50	uploads/dish_4_teriyaki_bowl.jpg	[]
32	6	Big Mac	western	15.90	8	CLASSIC	Two 100% beef patties, special Big Mac sauce, lettuce, cheddar cheese, pickles & onions on a sesame bun.	t	2026-12-29 18:17:58.735915	60	uploads/dish_32_mcd_big_mac.jpg	[{"name":"Extra Beef Patty","price":4.5},{"name":"Add Cheese Slice","price":1.5},{"name":"No Pickles","price":0}]
11	5	CEO Latté (Iced)	drinks	11.90	5	BESTSELLER	Rich dark-roast double espresso blended with silky milk and velvety cream.	t	2026-12-29 01:39:32.676846	50	uploads/dish_11_ceo_latte.jpg	[]
12	5	Iced Caramel Macchiato	drinks	12.50	6	POPULAR	Smooth espresso over chilled milk finished with buttery caramel drizzle.	t	2026-12-29 01:39:32.678305	50	uploads/dish_12_caramel_macchiato.jpg	[]
3	1	Crispy Kaya Butter Toast & Eggs	snacks	5.20	5	QUICK BITE	Charcoal-toasted bread with pandan kaya, cold butter slab & two soft-boiled eggs.	t	2026-11-23 23:57:31.087217	50	uploads/dish_3_1795696741.jpg	[]
9	2	NASI PUTIH AYAM MASAK MERAH	local	8.00	8	TOP FOOD	A classic Malaysian meal pairing steamed white rice with bone-in chicken pieces first fried with turmeric and then simmered in a glossy, spiced red tomato-and-chili grav	t	2026-12-20 17:01:05.11718	10	uploads/dish_new_1797757265_1797757265.jpg	[]
6	2	Matcha Latte	drinks	6.90	4	STUDY FUEL	Whisked Uji matcha layered over creamy oat milk and a double espresso shot.	t	2026-11-23 23:57:31.087217	50	uploads/dish_6_1797939143.jpg	[]
15	5	Butter Croissant	snacks	7.90	4	FRESH BAKE	Flaky, golden French-style butter pastry baked crisp daily.	t	2026-12-29 01:39:32.687257	50	uploads/dish_15_butter_croissant.jpg	[]
16	5	Iced Buttercrème Latté	drinks	11.90	5	SIGNATURE	Velvety butterscotch-cream espresso poured smoothly over chilled milk.	t	2026-12-29 01:42:19.933151	50	uploads/dish_16_buttercreme_latte.jpg	[]
19	5	Iced Café Americano	drinks	7.90	4	CLASSIC	Clean, bold double-shot house espresso served crisp over ice.	t	2026-12-29 01:42:19.945725	50	uploads/dish_19_americano.jpg	[]
20	5	Iced Café Mocha	drinks	11.90	5	CLASSIC	Rich dark cocoa fused with double espresso and creamy chilled milk.	t	2026-12-29 01:42:19.948588	50	uploads/dish_20_mocha.jpg	[]
22	5	Java Chip Frappé	drinks	13.90	6	FRAPPÉ	Ice-blended espresso and dark chocolate chips finished with whipped cream.	t	2026-12-29 01:42:19.954767	50	uploads/dish_22_java_chip_frappe.jpg	[]
23	5	Double Chocolate Chip Frappé	drinks	13.90	6	FRAPPÉ	Rich ice-blended cocoa loaded with crunchy dark chocolate chips.	t	2026-12-29 01:42:19.956167	50	uploads/dish_23_double_choc_frappe.jpg	[]
25	5	Pain au Chocolat	snacks	8.90	4	FRESH BAKE	Crisp, flaky laminated pastry filled with two batons of rich dark chocolate.	t	2026-12-29 01:42:19.959864	50	uploads/dish_25_pain_au_chocolat.jpg	[]
28	5	Creamy Carbonara Pasta	western	14.90	9	HOT MEAL	Al dente spaghetti tossed in rich parmesan cream sauce with savory turkey strips.	t	2026-12-29 01:42:19.964494	50	uploads/dish_28_carbonara.jpg	[]
29	5	Spicy Aglio Olio Chicken	western	14.50	9	HOT MEAL	Garlic-infused olive oil spaghetti with chili flakes and roasted chicken slices.	t	2026-12-29 01:42:19.965986	50	uploads/dish_29_aglio_olio.jpg	[]
5	2	Crispy Chicken Melt Burger	western	9.80	9	BESTSELLER	Toasted brioche bun, cheddar melt, crispy thigh cutlet, spicy mayo & fries.	t	2026-11-23 23:57:31.087217	50	uploads/dish_5_crispy_burger.jpg	[]
14	5	Australian Chocolate (Iced)	drinks	11.50	5	NON-COFFEE	Rich, velvety Australian cocoa poured over chilled fresh milk.	t	2026-12-29 01:39:32.682035	50	uploads/dish_14_australian_chocolate.jpg	[]
17	5	Iced Velvet Crème Latté	drinks	11.90	5	POPULAR	Double espresso crowned with silky cream and subtle vanilla sweetness.	t	2026-12-29 01:42:19.94054	50	uploads/dish_17_velvet_creme_latte.jpg	[]
18	5	Iced Gula Melaka Latté	drinks	11.50	5	MELAKA PICK	Fragrant Melaka palm sugar swirled into bold espresso and fresh milk.	t	2026-12-29 01:42:19.942676	50	uploads/dish_18_gula_melaka_latte.jpg	[]
24	5	Iced Passionfruit Peach Tea	drinks	9.90	4	REFRESHER	Chilled brewed tea infused with bright passionfruit and sweet peach.	t	2026-12-29 01:42:19.957844	50	uploads/dish_24_passionfruit_peach_tea.jpg	[]
26	5	Burnt Cheesecake Slice	snacks	13.90	3	DESSERT	Creamy Basque-style caramelized cheesecake with a soft center.	t	2026-12-29 01:42:19.961901	50	uploads/dish_26_burnt_cheesecake.jpg	[]
27	5	Salted Caramel Muffin	snacks	8.50	3	FRESH BAKE	Moist vanilla muffin with a gooey salted caramel core and crumb topping.	t	2026-12-29 01:42:19.963181	50	uploads/dish_27_salted_caramel_muffin.jpg	[]
21	5	Iced Strawberry Matcha	drinks	12.90	6	TRENDING	Sweet strawberry purée layered with cold milk and ceremonial matcha.	t	2026-12-29 01:42:19.951635	50	uploads/dish_21_strawberry_matcha.jpg	[]
13	5	Iced Japanese Matcha Latté	drinks	11.50	5	NON-COFFEE	Authentic ceremonial Japanese matcha whisked smoothly over cold milk.	t	2026-12-29 01:39:32.680154	50	uploads/dish_13_japanese_matcha.jpg	[]
8	1	Nasi Putih Ayam Buttermilk	local	7.00	8	NEW ITEM	Creamy buttermilk chicken served with warm white rice—comfort food at its best.	t	2026-11-24 00:14:08.973693	49	uploads/dish_8_1795451714.jpg	[]
31	6	Ayam Goreng McD (2pcs Spicy)	western	16.90	10	SIGNATURE	Two pieces of golden, extra-crispy Malaysian spicy fried chicken cooked fresh to order.	t	2026-12-29 18:17:58.728803	60	uploads/dish_31_mcd_ayam_goreng_mcd.jpg	[]
33	6	Double Cheeseburger	western	13.50	7	POPULAR	Two juicy beef patties layered with melted cheddar cheese, pickles, onions, ketchup & mustard.	t	2026-12-29 18:17:58.761052	60	uploads/dish_33_mcd_double_cheeseburger.jpg	[]
34	6	Filet-O-Fish	western	12.90	7	LIGHT PICK	Crispy golden fish fillet topped with creamy tartar sauce and melted cheddar on a steamed bun.	t	2026-12-29 18:17:58.775417	60	uploads/dish_34_mcd_filet_o_fish.jpg	[]
35	6	McChicken	western	11.90	6	VALUE PICK	Crispy seasoned chicken patty paired with shredded lettuce and creamy mayo in a warm sesame bun.	t	2026-12-29 18:17:58.778046	60	uploads/dish_35_mcd_mcchicken.jpg	[]
36	6	Nasi Lemak McD (1pc Ayam Goreng)	local	14.90	9	MALAYSIAN FAV	Fragrant coconut rice, spicy sambal, crispy anchovies, peanuts, fried egg & 1pc Ayam Goreng McD.	t	2026-12-29 18:17:58.798231	60	uploads/dish_36_mcd_nasi_lemak_mcd.jpg	[]
37	6	Bubur Ayam McD (Large)	local	10.50	6	COMFORT BOWL	Warm savoury chicken porridge topped with shredded chicken, spring onions, ginger, shallots & chillies.	t	2026-12-29 18:17:58.806917	60	uploads/dish_37_mcd_bubur_ayam_mcd.jpg	[]
38	6	Chicken McNuggets (9pcs)	snacks	14.50	7	SHAREABLE	Nine golden-fried tender chicken nuggets served with BBQ or Sweet & Sour dipping sauce.	t	2026-12-29 18:17:58.8147	60	uploads/dish_38_mcd_chicken_mcnuggets.jpg	[]
39	6	French Fries (Large)	snacks	8.50	4	CRISPY SIDE	World-famous golden shoestring potato fries served piping hot and lightly salted.	t	2026-12-29 18:17:58.825497	60	uploads/dish_39_mcd_french_fries.jpg	[]
40	6	Oreo McFlurry	snacks	8.90	4	SWEET TREAT	Creamy vanilla soft-serve swirled generously with crunchy crushed Oreo cookie bits.	t	2026-12-29 18:17:58.838492	60	uploads/dish_40_mcd_oreo_mcflurry.jpg	[]
10	5	Iced Spanish Latté	drinks	10.90	5	SIGNATURE	Velvety espresso layered with sweetened condensed milk and chilled fresh milk.	t	2026-12-29 01:39:32.671121	50	uploads/dish_10_spanish_latte.jpg	[{"name":"Upsize (Large)","price":2},{"name":"Extra Espresso Shot","price":2.5},{"name":"Oat Milk Swap","price":2},{"name":"Less Sweet","price":0}]
1	1	Nasi Lemak Ayam Berempah	local	8.50	8	CAMPUS FAVORITE	Fragrant coconut rice, house sambal, crispy spiced chicken & anchovies.	t	2026-11-23 23:57:31.087217	50	uploads/dish_nasi-lemak_1795451776.jpg	[{"name":"Extra Fried Egg (Telur Mata)","price":1.5},{"name":"Extra Sambal","price":1},{"name":"Less Spicy","price":0}]
41	6	Iced Milo (Medium)	drinks	7.90	3	CAMPUS FAV	Classic chilled Malaysian malted chocolate Milo served rich and refreshing over ice.	t	2026-12-29 18:17:58.845103	59	uploads/dish_41_mcd_iced_milo.jpg	[]
42	1	TESTING	local	2.00	8	NEW ITEM	TEST	t	2026-12-30 14:40:09.480919	50		[]
\.


--
-- Data for Name: order_items; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.order_items (id, order_id, menu_item_id, item_name, quantity, unit_price, special_notes) FROM stdin;
1	1	3	Crispy Kaya Butter Toast & Eggs	1	5.20	satria tuah 2-03-E
2	1	1	Nasi Lemak Ayam Berempah	1	8.50	satria tuah 2-03-E
3	2	8	Nasi Putih Ayam Buttermilk	13	7.00	satria tuah 2-03-E
4	3	1	Nasi Lemak Ayam Berempah	4	8.50	satria tuah 2-03-E
5	4	8	Nasi Putih Ayam Buttermilk	3	7.00	satria tuah 2-03-E
6	5	3	Crispy Kaya Butter Toast & Eggs	1	5.20	satria tuah 2-03-E
7	5	7	Crispy Ayam Gunting Spicy XXL	1	8.90	satria tuah 2-03-E
8	6	1	Nasi Lemak Ayam Berempah	1	8.50	satria tuah 2-03-E
9	6	6	Matcha Latte	1	6.90	satria tuah 2-03-E
10	7	1	Nasi Lemak Ayam Berempah	1	8.50	satria tuah 2-03-E
11	7	6	Matcha Latte	1	6.90	satria tuah 2-03-E
12	8	6	Matcha Latte	1	6.90	satria tuah 2-03-E
13	8	9	NASI PUTIH AYAM MASAK MERAH	2	8.00	satria tuah 2-03-E
14	9	6	Matcha Latte	1	6.90	satria tuah 2-03-E
16	12	41	Iced Milo (Medium)	1	7.90	satria tuah 2-03-E
17	13	8	Nasi Putih Ayam Buttermilk	1	7.00	satria tuah 2-03-E
\.


--
-- Data for Name: order_messages; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.order_messages (id, order_code, sender_role, sender_name, message, created_at) FROM stdin;
3	UF-965	rider	Muhammad Alif (Campus Runner)	🛵 On my way to the stall!	2026-11-28 13:21:51.783502
4	UF-965	student	Ahmad Rayyan	okay	2026-11-28 13:22:34.727021
5	UF-530	student	Sofea	🏢 I am waiting at the lobby entrance.	2026-11-30 11:02:53.519033
6	UF-837	rider	Muhammad Alif (Campus Runner)	On my way to the stall.	2026-12-29 02:32:40.652227
7	UF-837	rider	Muhammad Alif (Campus Runner)	Picked up your food, heading over now.	2026-12-29 02:32:43.721111
\.


--
-- Data for Name: orders; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.orders (id, order_code, user_id, seller_id, order_type, delivery_spot, delivery_note, total_amount, status, payment_method, created_at, rider_id, delivery_fee, customer_name, items_summary, stall_label, platform_commission, commission_charged, reject_reason) FROM stdin;
8	UF-753	1	2	delivery	Kolej Kediaman Lestari	satria tuah 2-03-E	25.90	preparing	UniFood E-Wallet	2026-12-29 18:09:51.842291	\N	3.00	Ahmad Rayyan	1x Matcha Latte, 2x NASI PUTIH AYAM MASAK MERAH	AL Baek Cafe · Engineering Campus	0.00	f	\N
2	UF-850	1	2	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	90.50	completed	UniFood E-Wallet	2026-11-27 18:20:05.234392	1	2.00	Ahmad Rayyan	13x Nasi Putih Ayam Buttermilk	AL Baek Cafe · Engineering Campus	0.00	f	\N
9	UF-899	1	2	delivery	Kolej Kediaman Lestari	satria tuah 2-03-E	9.90	completed	UniFood E-Wallet	2026-12-29 18:20:17.458054	\N	3.00	Ahmad Rayyan	1x Matcha Latte	AL Baek Cafe · Engineering Campus	0.69	t	\N
12	UF-238	1	6	delivery	Kolej Kediaman Lestari	satria tuah 2-03-E	16.40	preparing	UniFood E-Wallet	2026-12-30 14:26:12.933968	\N	8.50	Ahmad Rayyan	1x Iced Milo (Medium)	McDonald's Taman Buaya DT · Taman Buaya, Ayer Keroh · Drive-Thru	0.00	f	\N
4	UF-530	13	2	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	22.50	completed	UniFood E-Wallet	2026-11-30 11:02:36.565183	1	2.00	Sofea	3x Nasi Putih Ayam Buttermilk	AL Baek Cafe · Engineering Campus	0.00	f	\N
1	UF-403	1	1	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	15.20	completed	UniFood E-Wallet	2026-11-26 20:41:17.536255	1	2.00	Ahmad Pelajar	1x Crispy Kaya Butter Toast & Eggs, 1x Nasi Lemak Ayam Berempah	Cafe Abang Mirul · Main Campus	0.00	f	\N
13	UF-830	1	1	delivery	Kolej Kediaman Lestari	satria tuah 2-03-E	11.00	completed	UniFood E-Wallet	2026-12-30 14:27:00.096532	1	4.00	Ahmad Rayyan	1x Nasi Putih Ayam Buttermilk	Cafe Abang Mirul Gemok · Main Campus	0.70	t	\N
3	UF-965	1	1	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	33.50	completed	UniFood E-Wallet	2026-11-28 13:19:46.676508	1	2.00	Ahmad Rayyan	4x Nasi Lemak Ayam Berempah	Warung Bonda · Central court	0.00	f	\N
5	UF-160	1	1	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	15.60	completed	UniFood E-Wallet	2026-12-20 16:30:09.737947	1	2.00	Ahmad Rayyan	1x Crispy Kaya Butter Toast & Eggs, 1x Crispy Ayam Gunting Spicy XXL	Cafe Abang Mirul · Main Campus	0.00	f	\N
6	UF-951	1	1	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	16.90	preparing	UniFood E-Wallet	2026-12-29 02:30:49.876201	\N	2.00	Ahmad Rayyan	1x Nasi Lemak Ayam Berempah, 1x Matcha Latte	Warung Bonda · Central court	0.00	f	\N
7	UF-837	1	1	delivery	Kolej Kediaman Satria	satria tuah 2-03-E	16.90	completed	UniFood E-Wallet	2026-12-29 02:30:55.046138	1	2.00	Ahmad Rayyan	1x Nasi Lemak Ayam Berempah, 1x Matcha Latte	Warung Bonda · Central court	0.00	f	\N
\.


--
-- Data for Name: promo_items; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.promo_items (promo_id, menu_item_id, created_at) FROM stdin;
MIRUL2	1	2026-12-13 15:57:39.415976
MIRUL2	8	2026-12-13 15:57:39.420932
ALBAEK3	4	2026-12-13 15:57:39.423179
ALBAEK3	5	2026-12-13 15:57:39.425013
PROMOTEST	8	2026-12-20 16:26:48.127429
PROMOTEST	7	2026-12-20 16:26:48.133556
PROMOTEST	3	2026-12-20 16:26:48.135296
PROMOTEST	2	2026-12-20 16:26:48.13639
PROMOTEST	1	2026-12-20 16:26:48.137038
ALBAEK3	9	2026-12-20 17:20:15.685205
PROMODEMO	8	2026-12-30 14:38:10.903293
PROMODEMO	7	2026-12-30 14:38:10.906053
PROMODEMO	3	2026-12-30 14:38:10.906473
PROMODEMO	2	2026-12-30 14:38:10.906824
PROMODEMO	1	2026-12-30 14:38:10.907151
\.


--
-- Data for Name: promos; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.promos (promo_id, seller_id, promo_name, discount_value, start_date, end_date, is_active, created_at) FROM stdin;
MIRUL2	1	Mirul Signature Dishes RM2 Off	2.00	2026-12-13	2027-12-13	t	2026-12-13 15:57:39.401326
ALBAEK3	2	AL Baek Combo RM3 Off	3.00	2026-12-13	2027-12-13	t	2026-12-13 15:57:39.410363
PROMOTEST	1	SUPERSUNDAY	2.00	2026-12-20	2027-01-19	t	2026-12-20 16:26:48.11658
PROMODEMO	1	WEDNESDAY	2.00	2026-12-30	2027-01-29	t	2026-12-30 14:38:10.895631
\.


--
-- Data for Name: reviews; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reviews (id, order_code, user_id, reviewer_name, target_type, target_id, target_name, rating, comment, created_at, vendor_reply, vendor_replied_at) FROM stdin;
7	UF-830	1	Ahmad Rayyan	menu	8	Nasi Putih Ayam Buttermilk	5	good food	2026-12-30 14:29:26.168214	\N	\N
8	UF-830	1	Ahmad Rayyan	rider	1	Muhammad Alif (MCL 4821)	5		2026-12-30 14:29:30.674805	\N	\N
\.


--
-- Data for Name: riders; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.riders (id, user_id, rider_name, email, password_hash, phone, vehicle_type, vehicle_plate, is_online, current_zone, total_delivered, earnings_today, rating, created_at, avatar_url) FROM stdin;
1	\N	Muhammad Alif	rider@unifood.edu	$2y$10$OejHb.wY1dIc63X/QbEWKuo0hpVU029CiH1MCYib6czcX5i.Q.kDC	013-8821945	Motorcycle (Honda EX5)	MCL 4821	f	Main Campus (UTeM)	6	14.00	5.00	2026-11-24 01:00:04.690133	uploads/rider_1_1795632021.jpg
3	\N	Rais Hafizzudin	sarahguine87@gmail.com	$2y$10$OD.5SAxJzfHuC6Ev2a3ipuLxWGv3.uMG6JUajOWsMRdwR3UqoNZc2	019-2484799	Motorcycle	TCA 1277	t	Main Campus · UTeM	0	0.00	5.00	2026-12-20 16:40:57.012985	\N
\.


--
-- Data for Name: sellers; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.sellers (id, stall_name, owner_name, email, password_hash, phone, campus_location, created_at, is_open, operating_hours, avatar_url, prep_offset_mins, opening_time, closing_time, auto_schedule) FROM stdin;
4	LAPAU LAB	PUTERI ADLIN SOFEA	useralin793@gmail.com	$2y$10$1UFpeBem7tMXNBHQVqBxcOcsZsjVYxZ7HYKrcYAyWkkDKj42Hx0SW	016-2908914	Main Campus	2026-12-20 16:36:12.753636	t	7:30 AM - 6:30 PM	\N	0	08:00	22:00	f
5	ZUS Coffee Durian Tunggal	ZUS Coffee Durian Tunggal	zus@unifood.edu	$2y$10$PsBasNEwmpFoJ4R.siZro.gAWvGmwMnuNDwvgnJf22qfPE1Uy3/ou	06-553 2888	Durian Tunggal · Near UTeM Main Gate	2026-12-29 01:39:32.648271	t	8:00 AM - 10:00 PM	\N	0	08:00	22:00	f
6	McDonald's Taman Buaya DT	McDonald's Taman Buaya DT Manager	mcd@unifood.edu	$2y$10$bALkqKuxGNdchh0R4vQDFuzuyCMV2weaUSkTqA9YTZ9FlUKr1FGGO	06-231 5522	Taman Buaya, Ayer Keroh · Drive-Thru	2026-12-29 18:17:58.67361	t	24 Hours (Drive-Thru & Delivery)	\N	0	08:00	22:00	f
2	AL Baek Cafe	AL Baek	albaek@unifood.edu	$2y$10$MWqr/xWmVqVxDuHdZEqczuKcAQ5kmBpItK6zjCX2rSGaM3aWc.byG	012-3456789	Engineering Campus	2026-11-23 23:30:14.790913	f	7:30 AM - 6:30 PM	\N	0	08:00	22:00	f
1	Cafe Abang Mirul Gemok	Cafe Abang Mirul Gemuk	seller@unifood.edu	$2y$10$LPW6tc.CXIWGXuTjMGoyge4Jf4OobrT9x81Tewluiev6AQC9oWeYi	012-3456789	Main Campus	2026-10-30 04:01:19.132307	t	8:00 AM – 10:00 PM	\N	0	08:00	22:00	f
\.


--
-- Data for Name: sync_logs; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.sync_logs (id, node_key, direction, status, synced_summary, error_message, latency_ms, triggered_by, created_at) FROM stdin;
\.


--
-- Data for Name: sync_outbox; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.sync_outbox (id, node_key, event_type, payload_summary, status, attempts, last_error, created_at, synced_at) FROM stdin;
\.


--
-- Data for Name: user_profiles; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.user_profiles (profile_key, full_name, email, phone, stall_name, campus_location, vehicle_info, avatar_url, updated_at) FROM stdin;
student_1	Ahmad Rayyan	student@university.edu	012-3456789		Main Campus		uploads/profile_student_1_1795772894.jpg	2026-11-27 17:48:14.62237
seller_1	Cafe Abang Mirul Gemuk	seller@unifood.edu	012-3456789	Cafe Abang Mirul Gemok	Main Campus		\N	2026-11-27 17:49:44.610322
student_10	Ahmad Faiz	uchihabossku@gmail.com	016-2278914	\N	Main Campus	\N	\N	2026-11-28 19:45:18.53603
student_12	Muhammad Asrul	anaksungai56@gmail.com	0162218914	\N	Main Campus	\N	\N	2026-11-28 20:03:25.163839
student_13	Sofea	puteridlin@gmail.com	016-2298914	\N	Main Campus	\N	\N	2026-11-30 11:01:05.279703
seller_4	PUTERI ADLIN SOFEA (LAPAU LAB)	useralin793@gmail.com	016-2908914	LAPAU LAB	Main Campus	\N	\N	2026-12-20 16:36:12.771501
rider_3	Rais Hafizzudin	sarahguine87@gmail.com	019-2484799	\N	Main Campus · UTeM	Motorcycle · TCA 1277	\N	2026-12-20 16:40:57.017652
student_17	Sharveen	minimanimo459@gmail.com	016-2278914	\N	Main Campus	\N	\N	2026-12-20 16:55:53.747254
admin_14	Super Admin (UniFood)	admin@unifood.edu	010-0000001	Cafe Abang Mirul	UniFood HQ · UTeM Main Campus	Admin Fleet · ADMIN 01	uploads/profile_admin_14_1797939046.jpg	2026-12-22 19:30:46.557404
seller_5	ZUS Coffee Durian Tunggal	zus@unifood.edu	06-553 2888	ZUS Coffee Durian Tunggal	Durian Tunggal · Near UTeM Main Gate	\N	\N	2026-12-29 01:39:32.657834
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, username, email, password_hash, full_name, role, created_at, matric_number, phone, avatar_url) FROM stdin;
1	student	student@university.edu	$2y$10$SaN///qN3RVwMJGseW0yjOvHUH9Snpjj36R2rCXog5vcDtrjolwWS	Ahmad Rayyan	Student	2026-10-30 04:01:19.25309	\N	012-3456789	uploads/profile_student_1_1795772894.jpg
10	uchihabossku_484	uchihabossku@gmail.com	$2y$10$y8Q5HsW5kh5XxfbO27Ft8uSn9/KJrauVzcT4NxWzPB8vec.U5Tsei	Ahmad Faiz	Student	2026-11-28 19:45:18.533066	\N	016-2278914	\N
12	anaksungai56_506	anaksungai56@gmail.com	$2y$10$WEcvKS8/vk1LLvSfBg3BjOHAoOKUTyoYxRM30ubrpSE0XvMYqmDMq	Muhammad Asrul	Student	2026-11-28 20:03:25.161738	\N	0162218914	\N
13	puteridlin_457	puteridlin@gmail.com	$2y$10$gb1m2VNe9eRyo9Lq3Gsn3ebsMxDSCxsnw0tzTipoOKQH0V8XKMJbK	Sofea	Student	2026-11-30 11:01:05.277067	\N	016-2298914	\N
17	minimanimo459_927	minimanimo459@gmail.com	$2y$10$kaMro23npRk0dxOH2723euTOTEG4u0.LnJYwlQGcfyHgVZS4pmDNS	Sharveen	Student	2026-12-20 16:55:53.743074	\N	016-2278914	\N
\.


--
-- Data for Name: vendor_payouts; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.vendor_payouts (id, seller_id, stall_name, amount, bank_name, account_number, account_holder, status, admin_note, created_at, processed_at) FROM stdin;
\.


--
-- Data for Name: wallet_transactions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.wallet_transactions (id, wallet_key, tx_type, amount, description, order_code, created_at) FROM stdin;
1	student_1	topup	50.00	UniFood E-Wallet Starter Credit	\N	2026-11-26 20:39:50.585575
2	student_1	topup	10.00	UniFood E-Wallet Instant Top-Up (+RM 10.00)	\N	2026-11-26 20:40:42.170255
3	student_1	payment	-15.20	Paid via UniFood E-Wallet · Order #UF-403 (1x Crispy Kaya Butter Toast & Eggs, 1x Nasi Lemak Ayam Berempah)	UF-403	2026-11-26 20:41:17.525556
4	seller_1	vendor_payout	13.20	Auto-Transfer from Customer (Ahmad Pelajar) · Order #UF-403	UF-403	2026-11-26 20:41:17.534711
5	rider_1	rider_payout	2.00	Automatic Delivery Fee Transfer · Order #UF-403	UF-403	2026-11-26 20:43:06.329911
6	student_1	topup	100.00	UniFood E-Wallet Instant Top-Up (+RM 100.00)	\N	2026-11-27 18:20:00.971374
7	student_1	payment	-90.50	Paid via UniFood E-Wallet · Order #UF-850 (13x Nasi Putih Ayam Buttermilk)	UF-850	2026-11-27 18:20:05.229519
8	seller_2	vendor_payout	90.50	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-850	UF-850	2026-11-27 18:20:05.233802
9	rider_1	rider_payout	2.00	Automatic Delivery Fee Transfer · Order #UF-850	UF-850	2026-11-27 18:22:00.079097
10	student_1	topup	100.00	UniFood E-Wallet Instant Top-Up (+RM 100.00)	\N	2026-11-27 18:24:12.03786
11	seller_2	topup	20.00	UniFood E-Wallet Instant Top-Up (+RM 20.00)	\N	2026-11-28 13:15:26.526356
12	student_1	payment	-33.50	Paid via UniFood E-Wallet · Order #UF-965 (4x Nasi Lemak Ayam Berempah)	UF-965	2026-11-28 13:19:46.646804
13	seller_1	vendor_payout	33.50	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-965	UF-965	2026-11-28 13:19:46.673514
15	student_guest	topup	50.00	UniFood E-Wallet Starter Credit	\N	2026-11-28 19:34:06.232236
16	student_7	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 19:36:34.186671
17	student_8	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 19:39:30.227938
18	student_9	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 19:40:05.984188
19	student_10	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 19:45:18.539194
20	student_11	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 19:47:37.026211
21	student_12	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-28 20:03:25.16732
22	student_13	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-11-30 11:01:05.284283
23	student_13	payment	-22.50	Paid via UniFood E-Wallet · Order #UF-530 (3x Nasi Putih Ayam Buttermilk)	UF-530	2026-11-30 11:02:36.53103
24	seller_2	vendor_payout	20.50	Auto-Transfer from Customer (Sofea) · Order #UF-530	UF-530	2026-11-30 11:02:36.559622
25	rider_1	rider_payout	2.00	Automatic Delivery Fee Transfer · Order #UF-530	UF-530	2026-11-30 11:07:22.450727
26	student_1	payment	-15.60	Paid via UniFood E-Wallet · Order #UF-160 (1x Crispy Kaya Butter Toast & Eggs, 1x Crispy Ayam Gunting Spicy XXL)	UF-160	2026-12-20 16:30:09.732726
27	seller_1	vendor_payout	13.60	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-160	UF-160	2026-12-20 16:30:09.737223
28	rider_1	rider_payout	2.00	Automatic Delivery Fee Transfer · Order #UF-965	UF-965	2026-12-20 16:32:18.923935
29	rider_1	rider_payout	2.00	Automatic Delivery Fee Transfer · Order #UF-160	UF-160	2026-12-20 16:32:21.699291
30	student_17	topup	50.00	UniFood E-Wallet Welcome Starter Credit	\N	2026-12-20 16:55:53.751371
31	student_1	topup	20.00	UniFood E-Wallet Instant Top-Up (+RM 20.00)	\N	2026-12-29 02:27:15.137467
32	student_1	payment	-16.90	Paid via UniFood E-Wallet · Order #UF-951 (1x Nasi Lemak Ayam Berempah, 1x Matcha Latte)	UF-951	2026-12-29 02:30:49.870432
33	seller_1	vendor_payout	8.00	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-951	UF-951	2026-12-29 02:30:49.874118
34	seller_2	vendor_payout	6.90	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-951	UF-951	2026-12-29 02:30:49.875588
35	student_1	payment	-16.90	Paid via UniFood E-Wallet · Order #UF-837 (1x Nasi Lemak Ayam Berempah, 1x Matcha Latte)	UF-837	2026-12-29 02:30:55.040763
36	seller_1	vendor_payout	8.00	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-837	UF-837	2026-12-29 02:30:55.043642
37	seller_2	vendor_payout	6.90	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-837	UF-837	2026-12-29 02:30:55.04559
38	student_1	payment	-25.90	Paid via UniFood E-Wallet · Order #UF-753 (1x Matcha Latte, 2x NASI PUTIH AYAM MASAK MERAH)	UF-753	2026-12-29 18:09:51.833146
39	seller_2	vendor_payout	22.90	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-753	UF-753	2026-12-29 18:09:51.841548
40	student_1	payment	-9.90	Paid via UniFood E-Wallet · Order #UF-899 (1x Matcha Latte)	UF-899	2026-12-29 18:20:17.453779
41	seller_2	vendor_payout	6.90	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-899	UF-899	2026-12-29 18:20:17.457669
48	student_1	topup	10.00	UniFood E-Wallet Instant Top-Up (+RM 10.00)	\N	2026-12-29 18:31:44.783125
55	seller_2	commission_deduction	-0.69	UniFood Platform Commission (10% of RM 6.90) · Order #UF-899	UF-899	2026-12-30 13:44:43.199941
56	admin_14	platform_commission	0.69	10% Commission from AL Baek Cafe (RM 6.90) · Order #UF-899	UF-899	2026-12-30 13:44:43.200684
57	student_1	payment	-16.40	Paid via UniFood E-Wallet · Order #UF-238 (1x Iced Milo (Medium))	UF-238	2026-12-30 14:26:12.930772
58	seller_6	vendor_payout	7.90	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-238	UF-238	2026-12-30 14:26:12.93334
59	student_1	payment	-11.00	Paid via UniFood E-Wallet · Order #UF-830 (1x Nasi Putih Ayam Buttermilk)	UF-830	2026-12-30 14:27:00.092592
60	seller_1	vendor_payout	7.00	Auto-Transfer from Customer (Ahmad Rayyan) · Order #UF-830	UF-830	2026-12-30 14:27:00.09566
61	rider_1	rider_payout	4.00	Automatic Delivery Fee Transfer · Order #UF-830	UF-830	2026-12-30 14:28:46.142435
62	seller_1	commission_deduction	-0.70	UniFood Platform Commission (10% of RM 7.00) · Order #UF-830	UF-830	2026-12-30 14:28:46.153415
63	admin_14	platform_commission	0.70	10% Commission from Cafe Abang Mirul Gemok (RM 7.00) · Order #UF-830	UF-830	2026-12-30 14:28:46.154454
\.


--
-- Data for Name: wallets; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.wallets (wallet_key, owner_name, role_type, balance, updated_at) FROM stdin;
student_guest	Campus Guest	student	50.00	2026-11-28 19:34:06.22924
student_7	OTP Test Student	student	50.00	2026-11-28 19:36:34.185483
student_8	OTP Test Student	student	50.00	2026-11-28 19:39:30.225502
student_9	OTP Test Student	student	50.00	2026-11-28 19:40:05.983007
student_10	Ahmad Faiz	student	50.00	2026-11-28 19:45:18.537747
student_11	OTP Test Student	student	50.00	2026-11-28 19:47:37.024635
student_12	Muhammad Asrul	student	50.00	2026-11-28 20:03:25.165768
student_13	Sofea	student	27.50	2026-11-30 11:02:36.521385
seller_4	LAPAU LAB (Vendor E-Wallet)	seller	0.00	2026-12-20 16:36:12.774508
rider_3	Rais Hafizzudin (Rider E-Wallet)	rider	0.00	2026-12-20 16:40:57.020422
student_17	Sharveen	student	50.00	2026-12-20 16:55:53.749322
seller_5	ZUS Coffee Durian Tunggal (Vendor E-Wallet)	seller	0.00	2026-12-29 01:39:32.66235
seller_2	AL Baek Cafe (Vendor E-Wallet)	seller	173.91	2026-12-30 13:44:43.19945
seller_6	McDonald's Taman Buaya DT (Vendor E-Wallet)	seller	7.90	2026-12-30 14:26:12.9327
student_1	Ahmad Pelajar	student	38.20	2026-12-30 14:27:00.091652
rider_1	Muhammad Alif (Campus Runner)	rider	14.00	2026-12-30 14:28:46.141584
seller_1	Cafe Abang Mirul (Vendor E-Wallet)	seller	82.60	2026-12-30 14:28:46.152946
admin_14	Super Admin (UniFood) (Admin E-Wallet)	admin	1000.39	2026-12-30 14:28:46.154105
\.


--
-- Name: admins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.admins_id_seq', 14, true);


--
-- Name: email_verifications_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.email_verifications_id_seq', 11, true);


--
-- Name: favorites_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.favorites_id_seq', 1, false);


--
-- Name: menu_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_items_id_seq', 42, true);


--
-- Name: order_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_items_id_seq', 17, true);


--
-- Name: order_messages_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_messages_id_seq', 7, true);


--
-- Name: orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.orders_id_seq', 13, true);


--
-- Name: reviews_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reviews_id_seq', 8, true);


--
-- Name: riders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.riders_id_seq', 3, true);


--
-- Name: sellers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sellers_id_seq', 6, true);


--
-- Name: sync_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sync_logs_id_seq', 1, false);


--
-- Name: sync_outbox_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sync_outbox_id_seq', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 17, true);


--
-- Name: vendor_payouts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vendor_payouts_id_seq', 1, true);


--
-- Name: wallet_transactions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.wallet_transactions_id_seq', 63, true);


--
-- Name: admins admins_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admins
    ADD CONSTRAINT admins_email_key UNIQUE (email);


--
-- Name: admins admins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admins
    ADD CONSTRAINT admins_pkey PRIMARY KEY (id);


--
-- Name: admins admins_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admins
    ADD CONSTRAINT admins_username_key UNIQUE (username);


--
-- Name: email_verifications email_verifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.email_verifications
    ADD CONSTRAINT email_verifications_pkey PRIMARY KEY (id);


--
-- Name: favorites favorites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_pkey PRIMARY KEY (id);


--
-- Name: menu_items menu_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_items
    ADD CONSTRAINT menu_items_pkey PRIMARY KEY (id);


--
-- Name: order_items order_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_pkey PRIMARY KEY (id);


--
-- Name: order_messages order_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_messages
    ADD CONSTRAINT order_messages_pkey PRIMARY KEY (id);


--
-- Name: orders orders_order_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_order_code_key UNIQUE (order_code);


--
-- Name: orders orders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_pkey PRIMARY KEY (id);


--
-- Name: promo_items promo_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_items
    ADD CONSTRAINT promo_items_pkey PRIMARY KEY (promo_id, menu_item_id);


--
-- Name: promos promos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promos
    ADD CONSTRAINT promos_pkey PRIMARY KEY (promo_id);


--
-- Name: reviews reviews_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_pkey PRIMARY KEY (id);


--
-- Name: riders riders_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riders
    ADD CONSTRAINT riders_email_key UNIQUE (email);


--
-- Name: riders riders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riders
    ADD CONSTRAINT riders_pkey PRIMARY KEY (id);


--
-- Name: sellers sellers_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sellers
    ADD CONSTRAINT sellers_email_key UNIQUE (email);


--
-- Name: sellers sellers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sellers
    ADD CONSTRAINT sellers_pkey PRIMARY KEY (id);


--
-- Name: sync_logs sync_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_logs
    ADD CONSTRAINT sync_logs_pkey PRIMARY KEY (id);


--
-- Name: sync_outbox sync_outbox_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_outbox
    ADD CONSTRAINT sync_outbox_pkey PRIMARY KEY (id);


--
-- Name: favorites unique_user_favorite; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT unique_user_favorite UNIQUE (user_id, menu_item_id);


--
-- Name: user_profiles user_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_profiles
    ADD CONSTRAINT user_profiles_pkey PRIMARY KEY (profile_key);


--
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_key UNIQUE (username);


--
-- Name: vendor_payouts vendor_payouts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_payouts
    ADD CONSTRAINT vendor_payouts_pkey PRIMARY KEY (id);


--
-- Name: wallet_transactions wallet_transactions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wallet_transactions
    ADD CONSTRAINT wallet_transactions_pkey PRIMARY KEY (id);


--
-- Name: wallets wallets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wallets
    ADD CONSTRAINT wallets_pkey PRIMARY KEY (wallet_key);


--
-- Name: favorites favorites_menu_item_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_menu_item_id_fkey FOREIGN KEY (menu_item_id) REFERENCES public.menu_items(id) ON DELETE CASCADE;


--
-- Name: favorites favorites_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: menu_items menu_items_seller_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_items
    ADD CONSTRAINT menu_items_seller_id_fkey FOREIGN KEY (seller_id) REFERENCES public.sellers(id) ON DELETE CASCADE;


--
-- Name: order_items order_items_menu_item_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_menu_item_id_fkey FOREIGN KEY (menu_item_id) REFERENCES public.menu_items(id) ON DELETE SET NULL;


--
-- Name: order_items order_items_order_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_order_id_fkey FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE;


--
-- Name: orders orders_seller_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_seller_id_fkey FOREIGN KEY (seller_id) REFERENCES public.sellers(id) ON DELETE CASCADE;


--
-- Name: orders orders_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: promo_items promo_items_menu_item_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_items
    ADD CONSTRAINT promo_items_menu_item_id_fkey FOREIGN KEY (menu_item_id) REFERENCES public.menu_items(id) ON DELETE CASCADE;


--
-- Name: promo_items promo_items_promo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_items
    ADD CONSTRAINT promo_items_promo_id_fkey FOREIGN KEY (promo_id) REFERENCES public.promos(promo_id) ON DELETE CASCADE;


--
-- Name: promos promos_seller_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promos
    ADD CONSTRAINT promos_seller_id_fkey FOREIGN KEY (seller_id) REFERENCES public.sellers(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--



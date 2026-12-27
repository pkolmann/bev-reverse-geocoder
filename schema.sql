-- pg_dump -h localhost -U bev_read -d bev --schema-only --no-owner --no-privileges > schema.sql
--
-- PostgreSQL database dump
--

\restrict u4mrWhGezZTWEJehf327etEYdeOl55tKWDukLtjjRvzLboczUItj5zcUmSY0HBu

-- Dumped from database version 17.12 (Debian 17.12-0+deb13u1)
-- Dumped by pg_dump version 17.12 (Debian 17.12-0+deb13u1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: postgis; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS postgis WITH SCHEMA public;


--
-- Name: EXTENSION postgis; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION postgis IS 'PostGIS geometry and geography spatial types and functions';


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: bev_addresses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bev_addresses (
    municipality character varying NOT NULL,
    locality character varying NOT NULL,
    postcode character varying NOT NULL,
    street character varying NOT NULL,
    house_number character varying,
    subaddress character varying,
    house_name character varying,
    address_type character varying,
    house_function character varying,
    municipality_has_ambiguous_addresses boolean DEFAULT false NOT NULL,
    house_attribute character varying,
    gkz character varying,
    okz character varying,
    adrcd character varying,
    subcd character varying,
    point public.geography(Point,4326) NOT NULL,
    address_point public.geography(Point,4326) NOT NULL
);


--
-- Name: COLUMN bev_addresses.house_function; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.bev_addresses.house_function IS 'zugehörige Funktionskennziffer:
00 nicht bearbeitet
01 Apotheke
02 Einsatzzentrale/Rettungsdienst
03 Polizei
04 Feuerwehr
05 Gemeindeamt
06 Krankenanstalt
07 Tankstelle
08 Schule
99 zur Zeit keine Funktion zugeordnet
Mehrfachangaben sind möglich';


--
-- Name: COLUMN bev_addresses.house_attribute; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.bev_addresses.house_attribute IS 'Überwiegende Eigenschaft dieses Objektes:
01: Gebäude mit einer Wohnung
02: Gebäude mit zwei oder mehr Wohnungen
03: Wohngebäude für Gemeinschaften
04: Hotels und ähnliche Gebäude
05: Bürogebäude
06: Groß- und Einzelhandelsgebäude
07: Gebäude des Verkehrs- und Nachrichtenwesens
08: Industrie- und Lagergebäude
09: Gebäude für Kultur- und Freizeitzwecke sowie das Bildungs- und Gesundheitswesen';


--
-- Name: bev_date; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bev_date (
    date date NOT NULL
);


--
-- Name: bezirk; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bezirk (
    bzkz integer NOT NULL,
    bezirk character varying NOT NULL,
    blkz integer NOT NULL
);


--
-- Name: bundesland; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bundesland (
    blkz integer NOT NULL,
    bundesland character varying NOT NULL
);


--
-- Name: gemeinde; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.gemeinde (
    gkz integer NOT NULL,
    name character varying NOT NULL,
    status character varying,
    amt_plz integer,
    weitere_plz character varying,
    bzkz integer NOT NULL
);


--
-- Name: ortschaft; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ortschaft (
    gkz character varying NOT NULL,
    okz character varying NOT NULL,
    ortsname character varying NOT NULL
);


--
-- Name: bezirk bezirk_pk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bezirk
    ADD CONSTRAINT bezirk_pk PRIMARY KEY (bzkz);


--
-- Name: bundesland bundesland_pk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bundesland
    ADD CONSTRAINT bundesland_pk PRIMARY KEY (blkz);


--
-- Name: gemeinde gemeinde_pk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.gemeinde
    ADD CONSTRAINT gemeinde_pk PRIMARY KEY (name, gkz);


--
-- Name: ortschaft ortschaft_pk; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ortschaft
    ADD CONSTRAINT ortschaft_pk PRIMARY KEY (gkz, okz);


--
-- Name: bev_addresses_address_point; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_address_point ON public.bev_addresses USING gist (address_point);


--
-- Name: bev_addresses_gemeinde_number; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_gemeinde_number ON public.bev_addresses USING btree (gkz);


--
-- Name: bev_addresses_house_number; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_house_number ON public.bev_addresses USING btree (house_number);


--
-- Name: bev_addresses_locality; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_locality ON public.bev_addresses USING btree (locality);


--
-- Name: bev_addresses_municipality; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_municipality ON public.bev_addresses USING btree (municipality);


--
-- Name: bev_addresses_orts_number; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_orts_number ON public.bev_addresses USING btree (okz);


--
-- Name: bev_addresses_point; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_point ON public.bev_addresses USING gist (point);


--
-- Name: bev_addresses_street; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bev_addresses_street ON public.bev_addresses USING btree (street);


--
-- Name: gemeinde_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX gemeinde_name_index ON public.gemeinde USING btree (name);


--
-- Name: gemeindebzkz_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX gemeindebzkz_index ON public.gemeinde USING btree (bzkz);


--
-- Name: ortschaft_ortsname_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ortschaft_ortsname_index ON public.ortschaft USING btree (ortsname);


--
-- Name: bezirk bezirk_bundesland_blkz_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bezirk
    ADD CONSTRAINT bezirk_bundesland_blkz_fk FOREIGN KEY (blkz) REFERENCES public.bundesland(blkz) ON DELETE RESTRICT;


--
-- Name: gemeinde gemeinde_bezirk_bzkz_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.gemeinde
    ADD CONSTRAINT gemeinde_bezirk_bzkz_fk FOREIGN KEY (bzkz) REFERENCES public.bezirk(bzkz) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict u4mrWhGezZTWEJehf327etEYdeOl55tKWDukLtjjRvzLboczUItj5zcUmSY0HBu


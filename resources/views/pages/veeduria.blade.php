@extends('layouts.app')

@section('title', 'Red de Integridad - Veeduría')

@section('meta_description', 'Veeduría ciudadana de la Red de Integridad Lambayeque: consulta obras e inversiones públicas por CUI en Consulta Amigable (MEF), SSI, SEACE, Infobras, Contraloría y OECE.')

@push('styles')
    @vite('resources/css/pages/style-veeduria.css')
@endpush

@section('content')
    <div class="veeduria-container">
        <!-- Header -->
        <div class="veeduria-header">
            <h1><i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i> VEEDURÍA</h1>
            <p class="subtitle">
                Veeduría ciudadana de obras e inversiones públicas por Código Único de Inversión (CUI),
                integrando ejecución presupuestal de Consulta Amigable (MEF), SSI, Infobras, SEACE, Contraloría y OECE.
            </p>
        </div>

        <!-- Buscador por CUI -->
        <section class="veeduria-search-section" aria-label="Consulta de inversiones por CUI">
            <form id="veeduriaForm" class="veeduria-form" novalidate>
                <div class="veeduria-form-grid">
                    <div class="veeduria-field">
                        <label for="veeduriaCui">Código Único de Inversión (7 dígitos)</label>
                        <input
                            id="veeduriaCui"
                            name="cui"
                            type="text"
                            inputmode="numeric"
                            pattern="[1-9][0-9]{6}"
                            maxlength="7"
                            placeholder="Ej. 2069706"
                            autocomplete="off"
                            required
                        >
                    </div>

                    <div class="veeduria-field">
                        <label for="veeduriaYear">Año fiscal</label>
                        <input
                            id="veeduriaYear"
                            name="year"
                            type="number"
                            min="1999"
                            max="{{ (int) now()->format('Y') + 1 }}"
                            value="{{ now()->format('Y') }}"
                        >
                    </div>

                    <div class="veeduria-field">
                        <label for="veeduriaSource">Origen presupuestal</label>
                        <select id="veeduriaSource" name="source">
                            <option value="auto">Automático (Consulta Amigable → MEF SSI)</option>
                            <option value="consulta_amigable">Solo Consulta Amigable</option>
                            <option value="mef">Solo MEF SSI</option>
                        </select>
                    </div>

                    <div class="veeduria-submit-wrap">
                        <button id="veeduriaSubmitBtn" type="submit" class="veeduria-submit-btn">
                            <i class="fas fa-search" aria-hidden="true"></i> Consultar CUI
                        </button>
                    </div>
                </div>

                <div class="veeduria-options-row">
                    <label class="veeduria-checkbox">
                        <input id="veeduriaRefresh" type="checkbox">
                        <span>Forzar actualización en vivo (omitir caché)</span>
                    </label>
                    <span class="veeduria-hint">CUI de 7 dígitos, sin espacios ni letras.</span>
                </div>
            </form>
        </section>

        <!-- Estado de consulta -->
        <div id="veeduriaEstado" class="veeduria-status" aria-live="polite" hidden></div>

        <!-- Guía inicial antes de consultar -->
        <section id="veeduriaIntro" class="veeduria-guide-grid" aria-label="Alcance de la veeduría">
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon"><i class="fas fa-coins" aria-hidden="true"></i></div>
                <h3>1. Ejecución Presupuestal MEF</h3>
                <p>Verifica PIA, PIM, certificación, compromiso anual, devengado, girado y cadenas funcionales desde Consulta Amigable y SSI.</p>
            </article>
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon"><i class="fas fa-hard-hat" aria-hidden="true"></i></div>
                <h3>2. Contratos SEACE y Obras Infobras</h3>
                <p>Consulta contratistas, montos adjudicados, estado de ejecución física de la obra y enlace directo a los portales oficiales.</p>
            </article>
            <article class="veeduria-guide-card">
                <div class="veeduria-guide-icon"><i class="fas fa-shield-alt" aria-hidden="true"></i></div>
                <h3>3. Control CGR y Proveedores OECE</h3>
                <p>Revisa informes de control emitidos por Contraloría, aptitud de contratación en OECE, declaraciones de intereses y cuaderno de obra.</p>
            </article>
        </section>

        <!-- Resultados dinámicos -->
        <section id="veeduriaProyecto" class="veeduria-panel" hidden></section>
        <section id="veeduriaPresupuesto" class="veeduria-panel" hidden></section>
        <section id="veeduriaFuentes" class="veeduria-sources-grid" hidden></section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/veeduria.js')
@endpush

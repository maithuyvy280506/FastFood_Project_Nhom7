@extends('layouts.app')

@section('content')
@php
    $title = 'Tổng quan quản lý';
@endphp

<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */

    .db-page {
        --db-primary: #d65c43;
        --db-text: #293548;
        --db-muted: #8490a3;
        --db-border: #e7eaf0;
        --db-background: #f8fafc;

        width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--db-text);
    }

    .db-page *,
    .db-page *::before,
    .db-page *::after {
        box-sizing: border-box;
    }

    .db-page input,
    .db-page button,
    .db-page select {
        font-family: inherit;
    }

    .db-page h1,
    .db-page h2,
    .db-page h3,
    .db-page p {
        margin: 0;
    }

    /* ==================== TIÊU ĐỀ DASHBOARD ==================== */

    .db-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        padding: 22px 24px;
        margin-bottom: 22px;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
    }

    .db-header h1 {
        font-size: var(--ff-font-title);
        font-weight: 700;
        color: var(--db-text);
        line-height: 1.4;
    }

    .db-header-description {
        font-size: 13px;
        color: var(--db-muted);
        margin-top: 5px !important;
    }

    /* ==================== BỘ LỌC NGÀY ==================== */

    .db-date-filter {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0;
    }

    .db-date-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .db-date-group label {
        color: #64748b;
        font-size: var(--ff-font-text);
        font-weight: 500;
        white-space: nowrap;
    }

    .db-date-input {
        height: 42px;
        min-width: 145px;
        padding: 9px 12px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #ffffff;
        color: var(--db-text);
        font-size: var(--ff-font-control);
        outline: none;
        cursor: pointer;
        transition: .2s;
    }

    .db-date-input:focus {
        border-color: var(--db-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .10);
    }

.db-page .db-filter-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: 34px !important;
    min-height: 34px !important;
    padding: 5px 10px !important;
    border: none;
    border-radius: 6px;
    background: linear-gradient(100deg, #d65c43, #ed954c);
    color: #ffffff;
    font-size: var(--ff-font-control);
    font-weight: 600;
    line-height: 1.2;
    cursor: pointer;
    transition: .2s;
    white-space: nowrap;
    width: auto;
}
.db-page .db-filter-button i {
    font-size: 11px !important;
}

    .db-filter-button:hover {
        filter: brightness(.96);
    }

    .db-filter-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .db-refresh-button {
        border: 1px solid var(--db-border);
        background: #ffffff;
        color: var(--db-text);
    }

    /* ==================== THẺ THỐNG KÊ ==================== */

    .db-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }

    .db-stat-card {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        min-width: 0;
        min-height: 115px;
        padding: 22px 18px;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(30, 41, 59, .035);
        transition: transform .2s, box-shadow .2s;
    }

    .db-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 7px 20px rgba(30, 41, 59, .07);
    }

    .db-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        font-size: 20px;
        flex-shrink: 0;
    }

    .db-icon-green {
        background: #e9f9ef;
        color: #15803d;
    }

    .db-icon-orange {
        background: #fff1e6;
        color: #e76f38;
    }

    .db-icon-blue {
        background: #edf4ff;
        color: #2563eb;
    }

    .db-icon-red {
        background: #feecec;
        color: #dc2626;
    }

    .db-stat-content {
        flex: 1;
        min-width: 0;
    }

    .db-stat-label {
        font-size: var(--ff-font-small);
        font-weight: 500;
        color: #64748b;
        margin-bottom: 7px !important;
    }

    .db-stat-value {
        display: block;
        color: var(--db-text);
        font-size: var(--ff-font-metric);
        font-weight: 700;
        line-height: 1.3;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .db-stat-description {
        display: block;
        margin-top: 5px;
        color: #94a3b8;
        font-size: var(--ff-font-badge);
    }

    /* ==================== PANEL CHUNG ==================== */

    .db-panel {
        min-width: 0;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
        overflow: hidden;
    }

    .db-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        min-height: 75px;
        padding: 20px 22px;
        border-bottom: 1px solid var(--db-border);
    }

    .db-panel-title {
        display: flex;
        align-items: center;
        gap: 9px;
        color: var(--db-text);
        font-size: var(--ff-font-heading);
        font-weight: 700;
        line-height: 1.4;
    }

    .db-panel-title i {
        color: var(--db-primary);
        font-size: 15px;
    }

    .db-panel-description {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: var(--db-muted);
    }

    .db-view-all {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: var(--db-primary);
        text-decoration: none;
        white-space: nowrap;
    }

    .db-view-all:hover {
        color: #b94732;
        text-decoration: underline;
    }

    /* ==================== BIỂU ĐỒ VÀ ĐƠN CHỜ ==================== */

    .db-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(0, 1fr);
        gap: 22px;
        margin-bottom: 24px;
        align-items: stretch;
    }

    /* ==================== BIỂU ĐỒ ==================== */

    .db-chart-range {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 11px;
        background: #f8fafc;
        border: 1px solid var(--db-border);
        border-radius: 7px;
        font-size: var(--ff-font-small);
        font-weight: 500;
        color: #64748b;
        white-space: nowrap;
    }

    .db-chart-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 20px 24px 0;
    }

    .db-chart-total {
        font-size: var(--ff-font-metric);
        font-weight: 700;
        color: var(--db-text);
        line-height: 1.3;
    }

    .db-chart-caption {
        display: block;
        color: var(--db-muted);
        font-size: var(--ff-font-small);
        margin-top: 3px;
    }

    .db-chart-legend {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #64748b;
        font-size: var(--ff-font-small);
    }

    .db-legend-dot {
        width: 10px;
        height: 10px;
        background: var(--db-primary);
        border-radius: 50%;
        flex-shrink: 0;
    }

    .db-chart-wrapper {
        position: relative;
        width: 100%;
        padding: 15px 20px 20px;
        overflow-x: auto;
    }

    .db-chart {
        display: block;
        width: 100%;
        min-width: 420px;
        height: auto;
        overflow: visible;
        font-family: inherit;
    }

    .db-chart-axis {
        stroke: #dce1e9;
        stroke-width: 1;
    }

    .db-chart-gridline {
        stroke: #e9edf2;
        stroke-width: 1;
        stroke-dasharray: 5 5;
    }

    .db-chart-label {
        fill: #8490a3;
        font-size: var(--ff-font-badge);
        font-weight: 400;
    }
    .db-chart-empty-label {
        font-size: var(--ff-font-text);
    }

    .db-chart-line {
        fill: none;
        stroke: #d65c43;
        stroke-width: 2.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .db-chart-point {
        fill: #ffffff;
        stroke: #d65c43;
        stroke-width: 2;
        cursor: pointer;
    }

    .db-chart-point:hover,
    .db-chart-point:focus {
        fill: #d65c43;
        stroke: #ffffff;
        stroke-width: 2;
        outline: none;
    }

    .db-chart-tooltip {
        position: fixed;
        z-index: 9999;
        pointer-events: none;
        padding: 10px 14px;
        border-radius: 8px;
        background: #293548;
        color: #ffffff;
        font-size: var(--ff-font-small);
        box-shadow: 0 5px 15px rgba(0, 0, 0, .15);
        white-space: nowrap;
    }

    .db-chart-tooltip[hidden] {
        display: none;
    }

    /* ==================== ĐƠN CHỜ XÁC NHẬN ==================== */

    .db-pending-panel {
        display: flex;
        flex-direction: column;
    }

    .db-pending-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 13px 20px;
        background: #f8fafc;
        border-bottom: 1px solid var(--db-border);
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
    }

    .db-pending-list {
        flex: 1;
        max-height: 310px;
        overflow-y: auto;
        scrollbar-width: thin;
    }

    .db-pending-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 20px;
        border-bottom: 1px solid #eef0f4;
        color: var(--db-text);
        text-decoration: none;
        transition: .2s;
    }

    .db-pending-row:last-child {
        border-bottom: none;
    }

    .db-pending-row:hover {
        background: #fffaf7;
        color: var(--db-text);
        text-decoration: none;
    }

    .db-order-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 1;
    }

    .db-order-icon {
        width: 39px;
        height: 39px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff1e6;
        color: var(--db-primary);
        border-radius: 9px;
        font-size: 15px;
    }

    .db-order-code {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--db-primary);
    }

    .db-order-date {
        display: block;
        font-size: 11px;
        color: var(--db-muted);
        margin-top: 4px;
        overflow-wrap: anywhere;
    }

    .db-pending-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 20px;
        background: #fff4dc;
        color: #b45309;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .db-pending-status::before {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
    }

    .db-order-arrow {
        font-size: 11px;
        color: #a1aaba;
    }

    /* ==================== TOP KHÁCH HÀNG VÀ MÓN ĂN ==================== */

    .db-tops-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
        margin-bottom: 24px;
    }

    .db-top-heading {
        display: grid;
        grid-template-columns: 45px minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        padding: 13px 22px;
        background: #f8fafc;
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
        border-bottom: 1px solid var(--db-border);
    }

    .db-top-heading span:last-child {
        text-align: right;
    }

    .db-top-list {
        padding: 0 22px;
    }

    .db-top-row {
        display: grid;
        grid-template-columns: 45px minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        min-height: 67px;
        padding: 13px 0;
        border-bottom: 1px solid #eef0f4;
    }

    .db-top-row:last-child {
        border-bottom: none;
    }

    .db-rank {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 31px;
        height: 31px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 13px;
        font-weight: 700;
    }

    .db-rank-first {
        background: #fff1cc;
        color: #a16207;
    }

    .db-rank-second {
        background: #e8edf5;
        color: #475569;
    }

    .db-rank-third {
        background: #fce8dc;
        color: #b45309;
    }

    .db-top-name {
        min-width: 0;
        font-size: 13px;
        font-weight: 600;
        color: var(--db-text);
        overflow-wrap: anywhere;
    }

    .db-top-value {
        font-size: 13px;
        font-weight: 700;
        color: var(--db-primary);
        text-align: right;
        white-space: nowrap;
    }

    .db-quantity {
        color: #2563eb;
        background: #edf4ff;
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 12px;
    }

    /* ==================== TRẠNG THÁI TRỐNG ==================== */

    .db-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 10px;
        padding: 45px 18px;
        color: #94a3b8;
        text-align: center;
        font-size: 13px;
    }

    .db-empty i {
        font-size: 28px;
        color: #cbd5e1;
    }

    /* ==================== TRẠNG THÁI CẬP NHẬT ==================== */

    .db-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
        color: #8490a3;
        font-size: var(--ff-font-small);
    }

    .db-live-dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 4px rgba(34, 197, 94, .12);
    }

    .db-live-dot.is-error {
        background: #dc2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, .12);
    }

    /* ==================== RESPONSIVE ==================== */

    @media (max-width: 1250px) {
        .db-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1050px) {
        .db-main-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .db-header {
            align-items: flex-start;
        }
    }

    @container admin-content (max-width: 760px) {
        .db-header {
            padding: 18px;
        }

        .db-header h1 {
            font-size: var(--ff-font-title);
        }

        .db-tops-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .db-stat-grid {
            gap: 12px;
        }

        .db-stat-card {
            padding: 16px 13px;
            gap: 10px;
        }

        .db-stat-icon {
            width: 40px;
            height: 40px;
            font-size: 17px;
        }

        .db-stat-label {
            font-size: var(--ff-font-small);
        }

        .db-stat-value {
            font-size: var(--ff-font-metric);
        }

        .db-panel-header {
            padding: 17px;
        }

        .db-chart-wrapper {
            padding: 15px 12px;
        }
    }

    @container admin-content (max-width: 480px) {
        .db-date-filter {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
            gap: 10px;
        }

        .db-date-group {
            display: grid;
            align-content: start;
            gap: 5px;
            min-width: 0;
        }

        .db-date-input {
            width: 100%;
            min-width: 0;
            padding-inline: 8px;
        }

        .db-filter-button {
            padding-inline: 8px;
            white-space: normal;
        }

        .db-stat-card {
            flex-direction: column;
            gap: 8px;
        }

        .db-stat-value {
            font-size: var(--ff-font-metric);
        }

        .db-panel-title {
            font-size: var(--ff-font-heading);
        }

        .db-pending-row {
            padding: 13px;
            gap: 8px;
        }

        .db-order-icon {
            width: 32px;
            height: 32px;
        }

        .db-order-arrow {
            display: none;
        }

        .db-top-list {
            padding: 0 15px;
        }

        .db-top-heading {
            padding: 12px 15px;
        }

        .db-top-row,
        .db-top-heading {
            grid-template-columns: 32px minmax(0, 1fr) auto;
            gap: 9px;
        }
    }

    @container admin-content (max-width: 340px) {
        .db-date-group {
            grid-column: 1 / -1;
        }
    }

    /* Đồng bộ kích thước chữ với các trang quản lý */
    .admin-page.db-page {
        font-size: 12px;
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
    }
    .db-page .db-header h1 { font-size: var(--ff-font-title); }
    .db-page .db-panel-title { font-size: var(--ff-font-heading); }
    .db-page .db-stat-value, .db-page .db-chart-total { font-size: var(--ff-font-metric); }
    .db-page .db-stat-label, .db-page .db-date-group label,
    .db-page .db-date-input, .db-page .db-filter-button,
    .db-page .db-top-name, .db-page .db-top-value,
    .db-page .db-order-code, .db-page .db-rank,
    .db-page .db-pending-heading, .db-page .db-top-heading,
    .db-page .db-view-all, .db-page .db-empty { font-size: 12px !important; }
    .db-page .db-header-description, .db-page .db-stat-description,
    .db-page .db-panel-description, .db-page .db-chart-range,
    .db-page .db-chart-caption, .db-page .db-chart-legend,
    .db-page .db-chart-tooltip, .db-page .db-order-date,
    .db-page .db-pending-status, .db-page .db-quantity,
    .db-page .db-footer { font-size: 11px !important; }
    .db-page .db-chart-label { font-size: var(--ff-font-badge); }
    .db-page .db-date-input, .db-page .db-filter-button {
        height: 34px; min-height: 34px; padding: 5px 10px;
    }
    .db-page .db-header { padding: 14px 16px; gap: 10px; margin-bottom: 14px; }
    .db-page .db-stat-grid, .db-page .db-main-grid, .db-page .db-tops-grid { gap: 12px; margin-bottom: 14px; }
    .db-page .db-stat-card { padding: 14px 12px; gap: 10px; min-height: 90px; }
    .db-page .db-stat-icon { width: 36px; height: 36px; font-size: 16px; }
    .db-page .db-panel-header { min-height: 0; padding: 12px 14px; }
    .db-page .db-panel-title i { font-size: 13px; }
    .db-page .db-chart-summary { padding: 12px 14px 0; }
    .db-page .db-pending-heading, .db-page .db-pending-row, .db-page .db-top-heading { padding: 10px 14px; }
    .db-page .db-top-row { min-height: 48px; padding: 8px 0; }
    .db-page .db-order-icon { width: 32px; height: 32px; font-size: 13px; }
    .db-page .db-rank { width: 27px; height: 27px; }
    @media (max-width: 767px) {
        .db-page .db-header h1 { font-size: var(--ff-font-title); }
        .db-page .db-stat-value, .db-page .db-chart-total { font-size: var(--ff-font-metric); }
        .db-page .db-panel-title { font-size: var(--ff-font-heading); }
        .db-page .db-header, .db-page .db-panel-header { padding: 10px 12px; }
        .db-page .db-stat-card { padding: 10px; }
    }

    .db-page .db-main-grid { grid-template-columns:minmax(0,2fr) minmax(0,1fr); }
    .db-page .db-header { align-items:center; }
    .db-page .db-stat-card { border-top:3px solid #e7eaf0; }
    .db-page .db-stat-card:first-child { border-top-color:#15803d; }
    .db-page .db-stat-card:nth-child(2) { border-top-color:#e76f38; }
    .db-page .db-stat-card:nth-child(3) { border-top-color:#2563eb; }
    .db-page .db-stat-card:nth-child(4) { border-top-color:#dc2626; }
    .db-page .db-report-button { display:inline-flex; align-items:center; justify-content:center; gap:6px; border:1px solid #e7eaf0; background:#fff; color:#465367; border-radius:7px; min-height:34px; padding:6px 10px; font-size:var(--ff-font-control,12px); cursor:pointer; white-space:nowrap; }
    .db-page .db-report-button:hover { color:#d65c43; border-color:#d65c43; }
    .db-page .db-revenue-dot { background:#15803d; }
    .db-page .db-chart-legend { flex-wrap:wrap; }
    .db-page .db-chart { min-width:540px; }
    .db-page .db-week-panel { margin-bottom:14px; }
    .db-week-scroll { overflow-x:auto; }
    .db-week-table { width:100%; min-width:580px; border-collapse:collapse; font-size:var(--ff-font-table,12px); }
    .db-week-table th,.db-week-table td { padding:10px 14px; border-bottom:1px solid #eef0f4; text-align:right; white-space:nowrap; }
    .db-week-table th:first-child,.db-week-table td:first-child { text-align:left; }
    .db-week-table th { background:#f8fafc; color:#64748b; }
    .db-week-table td:nth-child(4) { color:#15803d; font-weight:700; }
    .db-week-track { display:inline-block; width:70px; height:6px; background:#e7eaf0; border-radius:5px; overflow:hidden; vertical-align:middle; margin-right:6px; }
    .db-week-track span { display:block; height:100%; background:#d65c43; }
    @media(max-width:1050px) { .db-page .db-main-grid { grid-template-columns:minmax(0,1fr); } }
    @media(max-width:767px) { .db-page .db-date-filter { width:100%; } .db-page .db-report-button { min-height:40px; } }
    /* Đồng bộ ba nút thao tác và thu gọn doanh thu tuần */
    .db-page #dashboardDateFilter :is(#dashboardFilterButton, #dashboardExport, #dashboardPrint) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        width: 100px !important;
        min-width: 100px !important;
        max-width: 100px;
        height: 34px !important;
        min-height: 34px !important;
        padding: 0 8px !important;
        border-radius: 7px;
        font-size: var(--ff-font-control, 12px) !important;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        flex: 0 0 100px;
    }
    .db-page .db-week-table { min-width: 0; }
    .db-page .db-week-table th, .db-page .db-week-table td { white-space: normal; }
    .db-page .db-week-table .db-week-revenue { color: #15803d; font-weight: 700; white-space: nowrap; }
    /* Giữ ba nút cùng một hàng khi không đủ chiều rộng */
    @container admin-content (max-width: 760px) {
        .db-page #dashboardDateFilter {
            display: grid;
            width: 100%;
            min-width: 0;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 6px;
        }
        .db-page #dashboardDateFilter .db-date-group {
            grid-column: span 3;
            display: grid;
            gap: 4px;
            min-width: 0;
        }
        .db-page #dashboardDateFilter .db-date-input {
            width: 100%;
            min-width: 0;
            padding-inline: 6px;
        }
        .db-page #dashboardDateFilter :is(#dashboardFilterButton, #dashboardExport, #dashboardPrint) {
            grid-column: span 2;
            width: 100% !important;
            min-width: 0 !important;
            max-width: none;
            height: 34px !important;
            min-height: 34px !important;
            padding: 0 4px !important;
            font-size: 11px !important;
        }
    }
    /* Responsive dự phòng theo chiều rộng màn hình */
    @media (max-width: 767px) {
        .db-page #dashboardDateFilter {
            display: grid;
            width: 100%;
            min-width: 0;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 6px;
        }
        .db-page #dashboardDateFilter .db-date-group {
            grid-column: span 3;
            display: grid;
            gap: 4px;
            min-width: 0;
        }
        .db-page #dashboardDateFilter .db-date-input {
            width: 100%;
            min-width: 0;
            padding-inline: 6px;
        }
        .db-page #dashboardDateFilter :is(#dashboardFilterButton, #dashboardExport, #dashboardPrint) {
            grid-column: span 2;
            width: 100% !important;
            min-width: 0 !important;
            max-width: none;
            height: 34px !important;
            min-height: 34px !important;
            padding: 0 4px !important;
            font-size: 11px !important;
        }
    }

    /* Hiển thị dd/MM/yyyy độc lập với ngôn ngữ trình duyệt.
       Input date gốc vẫn nhận thao tác và giữ giá trị ISO. */
    .db-page .db-date-display {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        min-width: 145px;
        color: #465367;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
        cursor: pointer;
    }
    .db-page .db-date-display:focus-within {
        border-color: var(--db-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .10);
    }
    .db-page .db-date-display > span { pointer-events: none; }
    .db-page .db-date-display > i { flex-shrink: 0; pointer-events: none; }
    .db-page .db-native-date {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        min-width: 0;
        margin: 0;
        padding: 0;
        opacity: 0;
        cursor: pointer;
    }
    .db-page .db-native-date::-webkit-calendar-picker-indicator {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        padding: 0;
        cursor: pointer;
    }
    @container admin-content (max-width: 760px) {
        .db-page .db-date-display { min-width: 0; width: 100%; }
    }
    @media (max-width: 767px) {
        .db-page .db-date-display { min-width: 0; width: 100%; }
    }

    .db-page .db-current-week { background: #fff8f3; }
    .db-page .db-week-current-label { display: block; color: #d65c43; font-size: 11px; margin-top: 3px; }
</style>

<div
    class="admin-page db-page"
    id="adminDashboard"
    data-stats-url="{{ route('admin.dashboard.stats') }}"
    data-order-base-url="{{ route('admin.orders.index') }}"
    data-initial-stats="{{ json_encode($stats, JSON_THROW_ON_ERROR) }}"
    data-events-port="{{ config('dashboard.events_enabled') ? config('dashboard.events_port') : '' }}"
>

    <!-- ==================== TIÊU ĐỀ VÀ BỘ LỌC ==================== -->

    <section class="db-header admin-page-header">

        <div>
            <h1>TỔNG QUAN QUẢN LÝ</h1>
        </div>

        <form class="db-date-filter" id="dashboardDateFilter">

            <div class="db-date-group">
                <label for="date-from">Từ</label>

                <div class="db-date-display db-date-input">
                    <span id="date-from-display" aria-hidden="true">{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</span>
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <input
                    class="db-native-date"
                    id="date-from"
                    name="from"
                    type="date"
                    value="{{ $dateFrom }}"
                    required
                >
                </div>
            </div>

            <div class="db-date-group">
                <label for="date-to">Đến</label>

                <div class="db-date-display db-date-input">
                    <span id="date-to-display" aria-hidden="true">{{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</span>
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <input
                    class="db-native-date"
                    id="date-to"
                    name="to"
                    type="date"
                    value="{{ $dateTo }}"
                    required
                >
                </div>
            </div>

            <button
                type="submit"
                class="db-filter-button"
                id="dashboardFilterButton"
            >
                Lọc
            </button>
            <button type="button" class="db-report-button" id="dashboardExport"> Xuất CSV</button>
            <button type="button" class="db-report-button" id="dashboardPrint"> In báo cáo</button>

        </form>

    </section>

    <!-- ==================== THỐNG KÊ TỔNG QUAN ==================== -->

    <section class="db-stat-grid" aria-label="Thống kê tổng quan">

        <!-- DOANH THU -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-green">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Tổng doanh thu
                </p>

                <strong class="db-stat-value" id="dashboardRevenue">
                    {{ number_format($stats['lifetime']['revenue'], 0, ',', '.') }}đ
                </strong>

                <small class="db-stat-description">
                    Toàn bộ đơn đã nhận món và đã thanh toán
                </small>

            </div>

        </article>

        <!-- CHỜ XÁC NHẬN -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-orange">
                <i class="fa-regular fa-clock"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Chờ xác nhận
                </p>

                <strong class="db-stat-value" id="dashboardPending">
                    {{ $stats['lifetime']['pending'] }}
                </strong>

                <small class="db-stat-description">
                    Toàn bộ đơn hàng cần xử lý
                </small>

            </div>

        </article>

        <!-- TỔNG ĐƠN HÀNG -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-blue">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Đơn ghi nhận doanh thu
                </p>

                <strong class="db-stat-value" id="dashboardTotal">
                    {{ $stats['lifetime']['total'] }}
                </strong>

                <small class="db-stat-description">
                    Tổng số đơn đủ điều kiện từ trước đến nay
                </small>

            </div>

        </article>

        <!-- TỈ LỆ HỦY -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-red">
                <i class="fa-regular fa-circle-xmark"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Tỉ lệ hủy đơn
                </p>

                <strong class="db-stat-value" id="dashboardCancelled">
                    {{ number_format($stats['lifetime']['cancellationRate'], 1, ',', '.') }}%
                </strong>

                <small class="db-stat-description">
                    Tỉ lệ đơn bị hủy toàn hệ thống
                </small>

            </div>

        </article>

    </section>

    <!-- ==================== BIỂU ĐỒ VÀ ĐƠN CHỜ XÁC NHẬN ==================== -->

    <section class="db-main-grid">

        <!-- BIỂU ĐỒ ĐƠN HÀNG -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-solid fa-chart-line"></i>
                        ĐƠN HÀNG VÀ DOANH THU TUẦN NÀY
                    </h2>

                    <small class="db-panel-description">
                        Từ thứ Hai đến Chủ nhật, không phụ thuộc bộ lọc ngày
                    </small>

                </div>

                <div class="db-chart-range">

                    <i class="fa-regular fa-calendar"></i>

                    <span id="dashboardChartRange">
                        {{ \Carbon\Carbon::parse($stats['calendarWeek']['from'])->format('d/m/Y') }}
                        -
                        {{ \Carbon\Carbon::parse($stats['calendarWeek']['to'])->format('d/m/Y') }}
                    </span>

                </div>

            </div>

            <div class="db-chart-summary">

                <div>

                    <strong class="db-chart-total" id="dbChartTotal">
                        {{ $stats['calendarWeek']['total'] }}
                    </strong>

                    <small class="db-chart-caption">
                        Đơn ghi nhận doanh thu trong tuần này
                    </small>

                </div>

                <div class="db-chart-legend">
                    <span class="db-legend-dot"></span>
                    Số đơn hàng <span class="db-legend-dot db-revenue-dot"></span> Doanh thu
                </div>

            </div>

            <div class="db-chart-wrapper">

                <svg
                    id="ordersChart"
                    class="db-chart"
                    viewBox="0 0 760 300"
                    role="img"
                    aria-label="Biểu đồ số đơn và doanh thu theo ngày"
                ></svg>

            </div>

        </article>

        <!-- ĐƠN HÀNG CHỜ XÁC NHẬN -->

        <article class="db-panel db-pending-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-regular fa-clock"></i>
                        CHỜ XÁC NHẬN
                    </h2>

                    <small class="db-panel-description">
                        5 đơn chờ xác nhận mới nhất (toàn hệ thống)
                    </small>

                </div>

                <a
                    class="db-view-all"
                    href="{{ route('admin.orders.index', ['status' => 0]) }}"
                >
                    Xem tất cả
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

            <div class="db-pending-heading">
                <span>Thông tin đơn</span>
                <span>Trạng thái</span>
            </div>

            <div class="db-pending-list" id="pendingOrdersList">

                @forelse($pendingOrders as $order)

                    <a
                        class="db-pending-row"
                        href="{{ route('admin.orders.show', $order['id']) }}"
                    >

                        <div class="db-order-left">

                            <div class="db-order-icon">
                                <i class="fa-solid fa-receipt"></i>
                            </div>

                            <div>

                                <strong class="db-order-code">
                                    {{ $order['code'] }}
                                </strong>

                                <small class="db-order-date">
                                    {{ $order['createdAt'] }}
                                </small>

                            </div>

                        </div>

                        <span class="db-pending-status">
                            Chờ xác nhận
                        </span>

                        <i class="fa-solid fa-chevron-right db-order-arrow"></i>

                    </a>

                @empty

                    <div class="db-empty">
                        <i class="fa-regular fa-circle-check"></i>
                        <span>Chưa có đơn chờ xác nhận</span>
                    </div>

                @endforelse

            </div>

        </article>

    </section>

    <section class="db-panel db-week-panel">
        <div class="db-panel-header">
            <div><h2 class="db-panel-title"><i class="fa-solid fa-calendar-week"></i> DOANH THU THEO TUẦN</h2>
            <small class="db-panel-description">4 tuần lịch gần nhất, từ thứ Hai đến Chủ nhật. Không phụ thuộc bộ lọc ngày.</small></div>
        </div>
        <div class="db-week-scroll"><table class="db-week-table">
            <thead><tr><th>Khoảng ngày</th><th>Tổng doanh thu (VNĐ)</th></tr></thead>
            <tbody id="dbWeeklyBody"></tbody>
        </table></div>
    </section>

    <!-- ==================== TOP KHÁCH HÀNG VÀ TOP MÓN ĂN ==================== -->

    <section class="db-tops-grid">

        <!-- TOP KHÁCH HÀNG -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        TOP KHÁCH HÀNG
                    </h2>

                    <small class="db-panel-description">
                        3 khách hàng chi tiêu cao nhất từ trước đến nay
                    </small>

                </div>

            </div>

            <div class="db-top-heading">
                <span>Hạng</span>
                <span>Khách hàng</span>
                <span>Chi tiêu</span>
            </div>

            <div class="db-top-list" id="topCustomersList">

                @forelse($topCustomers as $index => $customer)

                    @php
                        $rankClass = match($index) {
                            0 => 'db-rank-first',
                            1 => 'db-rank-second',
                            2 => 'db-rank-third',
                            default => '',
                        };
                    @endphp

                    <div class="db-top-row">

                        <span class="db-rank {{ $rankClass }}">
                            {{ $index + 1 }}
                        </span>

                        <strong class="db-top-name">
                            {{ $customer['name'] }}
                        </strong>

                        <span class="db-top-value">
                            {{ $customer['spent'] }}
                        </span>

                    </div>

                @empty

                    <div class="db-empty">
                        <i class="fa-solid fa-users"></i>
                        <span>Chưa có dữ liệu khách hàng</span>
                    </div>

                @endforelse

            </div>

        </article>

        <!-- TOP MÓN ĂN -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        TOP MÓN ĂN
                    </h2>

                    <small class="db-panel-description">
                        3 món bán chạy nhất từ các đơn đã nhận món và thanh toán
                    </small>

                </div>

            </div>

            <div class="db-top-heading">
                <span>Hạng</span>
                <span>Món ăn</span>
                <span>Số lượng</span>
            </div>

            <div class="db-top-list" id="topFoodsList">

                @forelse($topFoods as $index => $food)

                    @php
                        $rankClass = match($index) {
                            0 => 'db-rank-first',
                            1 => 'db-rank-second',
                            2 => 'db-rank-third',
                            default => '',
                        };
                    @endphp

                    <div class="db-top-row">

                        <span class="db-rank {{ $rankClass }}">
                            {{ $index + 1 }}
                        </span>

                        <strong class="db-top-name">
                            {{ $food['name'] }}
                        </strong>

                        <span class="db-top-value db-quantity">
                            {{ $food['quantity'] }} phần
                        </span>

                    </div>

                @empty

                    <div class="db-empty">
                        <i class="fa-solid fa-utensils"></i>
                        <span>Chưa có dữ liệu món ăn</span>
                    </div>

                @endforelse

            </div>

        </article>

    </section>

    <!-- ==================== THÔNG TIN CẬP NHẬT ==================== -->

    <div class="db-footer" role="status">

        <span class="db-live-dot" id="dbLiveDot" aria-hidden="true"></span>

        <span id="dbLiveStatus">
            @if (config('dashboard.events_enabled'))
                Đang kết nối cập nhật số liệu
            @endif
        </span>

        <span id="dbRefreshError" hidden>Chưa thể tải số liệu mới</span>

        <span id="dbLastUpdated">
            Cập nhật lúc: {{ now()->format('H:i:s') }}
        </span>

    </div>

    <!-- TOOLTIP BIỂU ĐỒ -->

    <div
        class="db-chart-tooltip"
        id="dbChartTooltip"
        hidden
    ></div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==================== KHAI BÁO ====================

        const dashboard = document.getElementById('adminDashboard');
        const { statsUrl, orderBaseUrl, initialStats, eventsPort } = dashboard.dataset;

        const form = document.getElementById('dashboardDateFilter');

        const fromInput = document.getElementById('date-from');

        const toInput = document.getElementById('date-to');

        const filterButton =
            document.getElementById('dashboardFilterButton');

        const refreshButton = document.getElementById('dashboardRefreshButton');
        const refreshError = document.getElementById('dbRefreshError');
        const tooltip =
            document.getElementById('dbChartTooltip');

        let reportStats = JSON.parse(initialStats);
        let appliedFrom = fromInput.value;

        let appliedTo = toInput.value;

        let activeRequest = null;

        let requestVersion = 0;

        let refreshQueued = false;
        let orderEvents = null;

        // ==================== ĐỊNH DẠNG DỮ LIỆU ====================

        function formatCurrency(value) {

            return new Intl.NumberFormat('vi-VN')
                .format(Number(value) || 0) + 'đ';

        }

        function formatDateLabel(value) {

            if (!value) return '--';

            const parts = value.split('-');

            return parts[2] + '/' + parts[1] + '/' + parts[0];

        }

        function setText(id, value) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value;
            }

        }

        // ==================== TẠO PHẦN TỬ HTML ====================

        function createElement(tag, className = '', text = '') {

            const element = document.createElement(tag);

            if (className) {
                element.className = className;
            }

            if (text !== '') {
                element.textContent = text;
            }

            return element;

        }

        function createEmptyState(message, iconClass) {

            const empty = createElement('div', 'db-empty');

            const icon = createElement('i', iconClass);

            const text = createElement('span', '', message);

            empty.append(icon, text);

            return empty;

        }

        // ==================== TOOLTIP BIỂU ĐỒ ====================

        function showChartTooltip(event, item) {

            tooltip.textContent =
                formatDateLabel(item.date) + ': ' + item.count + ' đơn | Doanh thu: ' + formatCurrency(item.revenue);

            tooltip.hidden = false;

            const x = Math.min(
                event.clientX + 12,
                window.innerWidth - tooltip.offsetWidth - 10
            );

            const y = Math.max(
                8,
                event.clientY - tooltip.offsetHeight - 12
            );

            tooltip.style.left = x + 'px';

            tooltip.style.top = y + 'px';

        }

        function hideChartTooltip() {

            tooltip.hidden = true;

        }

        // ==================== VẼ BIỂU ĐỒ ====================

        function renderDashboardChart(dailyData) {
            const svg = document.getElementById('ordersChart');
            if (!svg) return;
            hideChartTooltip();
            const rows = Array.isArray(dailyData) ? dailyData : [];
            svg.replaceChildren();
            const ns = 'http://www.w3.org/2000/svg';
            function draw(tag, attrs, text) {
                const el = document.createElementNS(ns, tag);
                Object.entries(attrs).forEach(([k,v]) => el.setAttribute(k,v));
                if (text !== undefined) el.textContent = text;
                svg.append(el);
                return el;
            }
            const left=48, right=680, top=30, bottom=250, height=bottom-top;
            const orderStep=Math.max(1,Math.ceil(Math.max(0,...rows.map(r=>Number(r.count)||0))/5));
            const moneyStep=Math.max(1000,Math.ceil(Math.max(0,...rows.map(r=>Number(r.revenue)||0))/5000)*1000);
            draw('text',{x:left,y:14,fill:'#d65c43','font-size':11},'Số đơn');
            draw('text',{x:right,y:14,fill:'#15803d','font-size':11,'text-anchor':'end'},'Doanh thu (nghìn đ)');
            for(let i=0;i<=5;i++) {
                const y=bottom-height*i/5;
                draw('line',{x1:left,x2:right,y1:y,y2:y,class:'db-chart-gridline'});
                draw('text',{x:left-8,y:y+4,'text-anchor':'end',fill:'#d65c43','font-size':11},orderStep*i);
                draw('text',{x:right+8,y:y+4,fill:'#15803d','font-size':11},new Intl.NumberFormat('vi-VN').format(moneyStep*i/1000));
            }
            if(!rows.length) { draw('text',{x:364,y:140,'text-anchor':'middle',fill:'#8490a3'},'Không có dữ liệu'); return; }
            const slot=(right-left)/rows.length;
            const points=rows.map((r,i)=>({x:left+slot*(i+.5),y:bottom-height*(Number(r.revenue)||0)/(moneyStep*5),r}));
            points.forEach(({x,r})=>{
                const h=height*(Number(r.count)||0)/(orderStep*5);
                draw('rect',{x:x-Math.min(30,slot*.64)/2,y:bottom-h,width:Math.min(30,slot*.64),height:h,rx:2,fill:'#d65c43',opacity:.75});
            });
            draw('polyline',{points:points.map(p=>p.x+','+p.y).join(' '),fill:'none',stroke:'#15803d','stroke-width':2.5,'stroke-linejoin':'round'});
            points.forEach(({x,y,r},i)=>{
                draw('circle',{cx:x,cy:y,r:rows.length>30?2:4,fill:'#15803d'});
                if(i===0||i===rows.length-1||i%Math.ceil(rows.length/8)===0) draw('text',{x,y:bottom+20,'text-anchor':'middle',class:'db-chart-label'},r.label);
                const label=formatDateLabel(r.date)+': '+r.count+' đơn, '+r.delivered+' đủ điều kiện, '+formatCurrency(r.revenue);
                const hit=draw('rect',{x:x-slot/2,y:top,width:slot,height,fill:'transparent',tabindex:0,'aria-label':label});
                const title=document.createElementNS(ns,'title'); title.textContent=label; hit.append(title);
                hit.addEventListener('pointermove',e=>showChartTooltip(e,r));
                hit.addEventListener('pointerleave',hideChartTooltip);
                hit.addEventListener('focus',()=>{const box=hit.getBoundingClientRect();showChartTooltip({clientX:box.left,clientY:box.top},r);});
                hit.addEventListener('blur',hideChartTooltip);
            });
        }

        function renderWeekly(rows) {
            const body = document.getElementById('dbWeeklyBody');
            body.replaceChildren();
            for (const row of rows || []) {
                const tr = document.createElement('tr');
                const date = value => String(value).split('-').reverse().join('/');
                const cell = createElement('td', '', date(row.from) + ' – ' + date(row.to));
                if (row.current) {
                    tr.classList.add('db-current-week');
                    cell.append(createElement('small', 'db-week-current-label', 'Tuần hiện tại'));
                }
                tr.append(cell);
                tr.append(createElement('td', 'db-week-revenue', formatCurrency(row.revenue)));
                body.append(tr);
            }
        }

        function renderCalendarWeek(stats) {
            const week = stats.calendarWeek;
            if (!week) return;
            setText('dbChartTotal', week.total);
            setText('dashboardChartRange', formatDateLabel(week.from) + ' - ' + formatDateLabel(week.to));
            renderDashboardChart(week.daily);
            renderWeekly(week.weekly);
        }

        function reportRows() {
            return [
                ['FASTFOOD STORE - BÁO CÁO DOANH THU'],
                ['Từ ngày',formatDateLabel(appliedFrom),'Đến ngày',formatDateLabel(appliedTo)],
                ['Quy tắc: đã nhận món và đã thanh toán; COD theo paid_at, QR theo thời điểm hoàn tất (VNĐ)'],
                ['Đơn ghi nhận',reportStats.total,'Đủ điều kiện',reportStats.delivered,'Đã hủy',reportStats.cancelled,'Doanh thu (VNĐ)',reportStats.revenue],
                [],['CHI TIẾT THEO NGÀY'],['Ngày','Đơn ghi nhận','Đủ điều kiện','Đã hủy','Doanh thu (VNĐ)'],
                ...reportStats.daily.map(r=>[formatDateLabel(r.date),r.count,r.delivered,r.cancelled,r.revenue]),
                [],['DOANH THU THEO TUẦN TRONG KỲ LỌC'],['Từ ngày','Đến ngày','Đơn ghi nhận','Đủ điều kiện','Doanh thu (VNĐ)'],
                ...reportStats.weekly.map(r=>[formatDateLabel(r.from),formatDateLabel(r.to),r.count,r.delivered,r.revenue])
            ];
        }
        document.getElementById('dashboardExport').addEventListener('click',()=>{
            const csv=reportRows().map(row=>row.map(v=>'"'+String(v??'').replace(/"/g,'""')+'"').join(',')).join('\r\n');
            const url=URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}));
            const a=document.createElement('a');a.href=url;a.download='Doanh-thu-'+appliedFrom+'_'+appliedTo+'.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
        });
        // In báo cáo chi tiết từ dữ liệu đơn đủ điều kiện, theo kỳ lọc thành công.
        let printingReport = false;
        document.getElementById('dashboardPrint').addEventListener('click', async () => {
            if (printingReport) return;
            const win = window.open('', '_blank');
            if (!win) { alert('Vui lòng cho phép mở cửa sổ để in báo cáo.'); return; }
            printingReport = true;
            const printFrom = appliedFrom, printTo = appliedTo;
            const doc = win.document;
            doc.title = 'Báo cáo chi tiết doanh thu';
            doc.documentElement.lang = 'vi';
            doc.body.textContent = 'Đang tải dữ liệu báo cáo...';
            try {
                const url = new URL(statsUrl, window.location.href);
                url.searchParams.set('from', printFrom);
                url.searchParams.set('to', printTo);
                url.searchParams.set('report', '1');
                const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin', cache: 'no-store'});
                if (!response.ok) throw new Error('Không thể tải báo cáo. Vui lòng kiểm tra quyền truy cập và thử lại.');
                const data = await response.json();
                if (!data.report) throw new Error('Chưa nhận được dữ liệu báo cáo chi tiết. Hãy cập nhật Controller.');
                if (win.closed) return;
                const report = data.report;
                doc.body.replaceChildren();
                const style = doc.createElement('style');
                style.textContent = `
                    @page { size: A4 portrait; margin: 18mm 15mm; }
                    * { box-sizing: border-box; }
                    body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.35; color: #000; margin: 0; }
                    .sheet { max-width: 180mm; margin: 0 auto; }
                    .report-head { display: flex; justify-content: space-between; gap: 15px; margin-bottom: 24px; }
                    .right { text-align: right; } .center { text-align: center; }
                    h1 { font-size: 18pt; text-align: center; line-height: 1.3; margin: 0 0 5px; }
                    h2 { font-size: 12pt; margin: 20px 0 7px; break-after: avoid; page-break-after: avoid; }
                    p { margin: 5px 0; }
                    .unit { text-align: right; font-style: italic; font-size: 11pt; margin: 6px 0 3px; }
                    table { width: 100%; border-collapse: collapse; font-size: 10.5pt; table-layout: fixed; }
                    th,td { border: 0.7pt solid #333; padding: 6px 5px; vertical-align: middle; overflow-wrap: anywhere; }
                    th { text-align: center; font-weight: bold; }
                    .number { text-align: right; font-variant-numeric: tabular-nums; }
                    thead { display: table-header-group; } tfoot { display: table-row-group; font-weight: bold; }
                    tr { break-inside: avoid; page-break-inside: avoid; }
                    .note { font-size: 10.5pt; margin-top: 10px; }
                    .signature { margin-top: 24px; break-inside: avoid; page-break-inside: avoid; }
                    .sign-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; text-align: center; }
                    .sign-name { margin-top: 65px; font-weight: bold; }
                    .print-tools { text-align: center; padding: 14px; }
                    .print-tools button { padding: 8px 18px; cursor: pointer; font: 14px Arial,sans-serif; }
                    @media screen { body { background: #eef0f3; padding: 16px; } .sheet { background: #fff; padding: 15mm; max-width: 210mm; box-shadow: 0 2px 12px #0001; } }
                    @media print { .print-tools { display: none; } .sheet { max-width: none; } }
                `;
                doc.head.append(style);
                function add(tag, text = '', parent = doc.body, cls = '') {
                    const el = doc.createElement(tag);
                    if (cls) el.className = cls;
                    el.textContent = String(text ?? '');
                    parent.append(el);
                    return el;
                }
                const money = n => new Intl.NumberFormat('vi-VN').format(Number(n) || 0);
                const dateLabel = d => String(d).split('-').reverse().join('/');
                const tools = add('div', '', doc.body, 'print-tools');
                const button = add('button', 'In / Lưu PDF', tools); button.onclick = () => win.print();
                const sheet = add('main', '', doc.body, 'sheet');
                const head = add('div', '', sheet, 'report-head');
                const left = add('div', '', head);
                add('strong', 'FASTFOOD STORE', left); add('div', 'Bộ phận quản lý cửa hàng', left);
                const right = add('div', '', head, 'right');
                add('strong', 'BÁO CÁO NỘI BỘ', right); add('div', 'Ngày lập: ' + report.issuedAt, right);
                add('h1', 'BÁO CÁO CHI TIẾT DOANH THU CỬA HÀNG', sheet);
                add('p', 'Từ ngày ' + report.from + ' đến ngày ' + report.to, sheet, 'center');
                add('h2', 'I. Tổng quan doanh thu', sheet);
                add('strong', money(report.count) + ' đơn', add('p', 'Tổng số đơn ghi nhận doanh thu: ', sheet));
                add('strong', money(report.revenue) + ' đồng', add('p', 'Tổng doanh thu trong kỳ: ', sheet));
                function table(title, headers, widths, rows, numeric, centered, totalCells) {
                    add('h2', title, sheet); add('p', 'Đơn vị tính: VNĐ', sheet, 'unit');
                    const t = add('table', '', sheet);
                    const cg = add('colgroup', '', t);
                    widths.forEach(w => { add('col', '', cg).style.width = w + '%'; });
                    const tr = add('tr', '', add('thead', '', t));
                    headers.forEach(h => add('th', h, tr));
                    const body = add('tbody', '', t);
                    rows.forEach(row => {
                        const r = add('tr', '', body);
                        row.forEach((v,i) => add('td', v, r, numeric.includes(i) ? 'number' : centered.includes(i) ? 'center' : ''));
                    });
                    if (!rows.length) { const td = add('td', 'Không có đơn hàng ghi nhận doanh thu.', add('tr', '', body), 'center'); td.colSpan = headers.length; }
                    const total = add('tr', '', add('tfoot', '', t));
                    totalCells.forEach(cell => { const td = add('td', cell.text, total, cell.cls || ''); td.colSpan = cell.span || 1; });
                }
                table('II. Tổng hợp doanh thu theo ngày', ['STT','Kỳ ghi nhận','Số đơn','Doanh thu'], [8,48,16,28],
                    report.daily.map((r,i) => [i+1,dateLabel(r.date),money(r.count),money(r.revenue)]), [2,3], [0],
                    [{text:'Tổng cộng',span:2},{text:money(report.count),cls:'number'},{text:money(report.revenue),cls:'number'}]);
                table('III. Chi tiết đơn hàng ghi nhận doanh thu', ['STT','Mã đơn','Khách hàng','Thời gian ghi nhận','Thanh toán','Doanh thu'], [7,12,26,23,16,16],
                    report.orders.map((r,i) => [i+1,r.code,r.customer,r.createdAt,r.payment,money(r.revenue)]), [5], [0,3],
                    [{text:'Tổng cộng ('+money(report.count)+' đơn)',span:5},{text:money(report.revenue),cls:'number'}]);
                const note = add('p', '', sheet, 'note');
                add('strong','Ghi chú: ',note);
                note.append(doc.createTextNode('Doanh thu chỉ tính đơn đã nhận món và đã thanh toán. COD ghi nhận theo ngày xác nhận tiền; QR theo ngày hoàn tất nhận món và thanh toán, dựa trên updated_at và paid_at. Số liệu được truy xuất tại thời điểm lập báo cáo.'));
                const sign = add('div','',sheet,'signature');
                const [day,month,year] = report.issuedAt.split('/');
                add('p','Ngày '+Number(day)+' tháng '+Number(month)+' năm '+year,sign,'right').style.fontStyle='italic';
                const grid = add('div','',sign,'sign-grid');
                const maker = add('div','',grid), manager = add('div','',grid);
                add('strong','Người lập báo cáo',maker); add('p','(Ký, ghi rõ họ tên)',maker).style.fontStyle='italic';
                add('p',report.preparedBy,maker,'sign-name');
                add('strong','Quản lý cửa hàng',manager); add('p','(Ký, ghi rõ họ tên)',manager).style.fontStyle='italic';
                add('p','',manager,'sign-name');
                win.focus(); win.print();
            } catch (error) {
                if (!win.closed) doc.body.textContent = error.message || 'Không thể tải báo cáo.';
            } finally { printingReport = false; }
        });

        // ==================== HIỂN THỊ TOP ====================

        function renderTopList(elementId, rows, type) {

            const container =
                document.getElementById(elementId);

            if (!container) return;

            container.replaceChildren();

            rows = Array.isArray(rows) ? rows : [];

            if (rows.length === 0) {

                container.appendChild(createEmptyState(

                    type === 'customer'
                        ? 'Chưa có dữ liệu khách hàng'
                        : 'Chưa có dữ liệu món ăn',

                    type === 'customer'
                        ? 'fa-solid fa-users'
                        : 'fa-solid fa-utensils'

                ));

                return;

            }

            rows.forEach(function (row, index) {

                const item = createElement('div', 'db-top-row');

                let rankClass = 'db-rank';

                if (index === 0) {

                    rankClass += ' db-rank-first';

                } else if (index === 1) {

                    rankClass += ' db-rank-second';

                } else if (index === 2) {

                    rankClass += ' db-rank-third';

                }

                const rank = createElement(
                    'span',
                    rankClass,
                    index + 1
                );

                const name = createElement(
                    'strong',
                    'db-top-name',
                    row.name ?? 'Không xác định'
                );

                const value = createElement(

                    'span',

                    type === 'customer'
                        ? 'db-top-value'
                        : 'db-top-value db-quantity',

                    type === 'customer'
                        ? row.spent
                        : row.quantity + ' phần'

                );

                item.append(rank, name, value);

                container.appendChild(item);

            });

        }

        // ==================== HIỂN THỊ ĐƠN CHỜ XÁC NHẬN ====================

        function renderPendingOrders(rows) {

            const container =
                document.getElementById('pendingOrdersList');

            if (!container) return;

            container.replaceChildren();

            rows = Array.isArray(rows) ? rows : [];

            if (rows.length === 0) {

                container.appendChild(createEmptyState(
                    'Chưa có đơn chờ xác nhận',
                    'fa-regular fa-circle-check'
                ));

                return;

            }

            rows.forEach(function (order) {

                const link = createElement(
                    'a',
                    'db-pending-row'
                );

                link.href = orderBaseUrl
                    + '/'
                    + encodeURIComponent(order.id);

                const left = createElement(
                    'div',
                    'db-order-left'
                );

                const iconWrapper = createElement(
                    'div',
                    'db-order-icon'
                );

                iconWrapper.appendChild(createElement(
                    'i',
                    'fa-solid fa-receipt'
                ));

                const details = createElement('div');

                const code = createElement(
                    'strong',
                    'db-order-code',
                    order.code
                );

                const createdAt = createElement(
                    'small',
                    'db-order-date',
                    order.createdAt
                );

                details.append(code, createdAt);

                left.append(iconWrapper, details);

                const status = createElement(
                    'span',
                    'db-pending-status',
                    'Chờ xác nhận'
                );

                const arrow = createElement(
                    'i',
                    'fa-solid fa-chevron-right db-order-arrow'
                );

                link.append(left, status, arrow);

                container.appendChild(link);

            });

        }

        // ==================== CẬP NHẬT THỐNG KÊ ====================

        function renderDashboard(stats, from, to) {

            setText(
                'dashboardRevenue',
                formatCurrency(stats.lifetime.revenue)
            );

            setText(
                'dashboardPending',
                stats.lifetime.pending
            );

            setText(
                'dashboardTotal',
                stats.lifetime.total
            );

            setText(
                'dashboardCancelled',
                (Number(stats.lifetime.cancellationRate) || 0)
                    .toFixed(1)
                    .replace('.', ',') + '%'
            );



            reportStats = stats;
            renderCalendarWeek(stats);

            renderTopList(
                'topCustomersList',
                stats.topCustomers,
                'customer'
            );

            renderTopList(
                'topFoodsList',
                stats.topFoods,
                'food'
            );

            renderPendingOrders(stats.pendingOrders);

        }

        // ==================== HIỂN THỊ THỜI GIAN CẬP NHẬT ====================

        function updateLastRefresh() {

            const time = new Intl.DateTimeFormat('vi-VN', {
                timeZone: 'Asia/Ho_Chi_Minh',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(new Date());

            setText(
                'dbLastUpdated',
                'Cập nhật lúc: ' + time
            );

            refreshError.hidden = true;

        }

        function showRefreshError() {

            refreshError.hidden = false;

        }

        // Đồng bộ ngày hiển thị, giữ nguyên input ISO cho AJAX và báo cáo.
        [fromInput, toInput].forEach(input => {
            const display = document.getElementById(input.id + '-display');
            const syncDateDisplay = () => {
                display.textContent = input.value ? formatDateLabel(input.value) : 'dd/MM/yyyy';
            };
            input.addEventListener('input', () => { syncDateDisplay(); validateDateRange(); });
            input.addEventListener('change', syncDateDisplay);
            input.addEventListener('click', () => {
                if (typeof input.showPicker === 'function') {
                    try { input.showPicker(); } catch (_) { /* Dùng lịch mặc định của trình duyệt. */ }
                }
            });
            syncDateDisplay();
        });

        // ==================== KIỂM TRA THỜI GIAN ====================

        function validateDateRange() {

            fromInput.setCustomValidity('');

            toInput.setCustomValidity('');

            if (fromInput.value) {

                toInput.min = fromInput.value;

            } else {

                toInput.removeAttribute('min');

            }

            if (!fromInput.value || !toInput.value) {
                return false;
            }

            if (fromInput.value > toInput.value) {

                toInput.setCustomValidity(
                    'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.'
                );

                return false;

            }

            return true;

        }

        fromInput.addEventListener(
            'change',
            validateDateRange
        );

        toInput.addEventListener(
            'change',
            validateDateRange
        );

        // ==================== TẢI DỮ LIỆU AJAX ====================

        async function loadDashboard(from, to, manual = false) {

            // Hủy yêu cầu cũ khi người dùng lọc lại
            if (activeRequest) {
                activeRequest.abort();
            }

            const controller = new AbortController();

            activeRequest = controller;

            const currentVersion = ++requestVersion;
            if (refreshButton) refreshButton.disabled = true;

            if (manual) {

                filterButton.disabled = true;
                document.getElementById('dashboardExport').disabled = true;
                document.getElementById('dashboardPrint').disabled = true;

                filterButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Đang lọc...';

            }

            try {

                const params = new URLSearchParams({
                    from: from,
                    to: to
                });

                const response = await fetch(
                    statsUrl + '?' + params.toString(),
                    {
                        method: 'GET',

                        headers: {
                            Accept: 'application/json'
                        },

                        credentials: 'same-origin',

                        cache: 'no-store',

                        signal: controller.signal
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.stats) {

                    throw new Error(
                        data.message
                        || 'Không thể tải dữ liệu thống kê.'
                    );

                }

                // Không cho dữ liệu cũ ghi đè bộ lọc mới
                if (currentVersion !== requestVersion) {
                    return;
                }

                renderDashboard(data.stats, from, to);

                appliedFrom = from;

                appliedTo = to;

                updateLastRefresh();

            } catch (error) {

                if (
                    error.name === 'AbortError'
                    || currentVersion !== requestVersion
                ) {
                    return;
                }

                showRefreshError();

                if (manual) {

                    if (typeof showSiteToast === 'function') {

                        showSiteToast(
                            error.message,
                            'error'
                        );

                    } else {

                        alert(error.message);

                    }

                }

            } finally {

                if (currentVersion === requestVersion) {

                    activeRequest = null;


                    filterButton.disabled = false;
                    document.getElementById('dashboardExport').disabled = false;
                    document.getElementById('dashboardPrint').disabled = false;

                    if (refreshButton) refreshButton.disabled = false;
                    filterButton.innerHTML =
                        'Lọc';

                    if (refreshQueued) {
                        refreshQueued = false;
                        refreshDashboard();
                    }

                }

            }

        }

        // ==================== LỌC THEO NGÀY ====================

        form.addEventListener('submit', function (event) {

            event.preventDefault();

            if (!validateDateRange()) {

                form.reportValidity();

                return;

            }

            loadDashboard(
                fromInput.value,
                toInput.value,
                true
            );

        });

        // ==================== KHỞI TẠO ====================

        validateDateRange();

        renderCalendarWeek(reportStats);

        function refreshDashboard() {
            if (document.hidden) return;

            if (activeRequest) {
                refreshQueued = true;
                return;
            }

            loadDashboard(appliedFrom, appliedTo);
        }

        function setConnectionStatus(message, hasError) {
            setText('dbLiveStatus', message);
            document.getElementById('dbLiveDot')?.classList.toggle('is-error', hasError);
        }

        function connectToOrderEvents() {
            if (!eventsPort || (orderEvents && orderEvents.readyState !== EventSource.CLOSED)) return;

            const eventsUrl = new URL('/dashboard-events', window.location.href);
            eventsUrl.port = eventsPort;
            orderEvents = new EventSource(eventsUrl, { withCredentials: true });
            orderEvents.addEventListener('open', function () {
                setConnectionStatus('Đã kết nối cập nhật số liệu', false);
                refreshDashboard();
            });
            orderEvents.addEventListener('order-changed', refreshDashboard);
            orderEvents.addEventListener('error', function () {
                setConnectionStatus('Mất kết nối cập nhật số liệu', true);
            });
        }

        function refreshVisibleDashboard() {
            if (document.hidden) return;

            connectToOrderEvents();
            refreshDashboard();
        }

        connectToOrderEvents();
        if (!eventsPort) setConnectionStatus('Cập nhật định kỳ', false);
        window.setInterval(refreshDashboard, 30000);
        refreshButton?.addEventListener('click', refreshVisibleDashboard);
        document.addEventListener('visibilitychange', refreshVisibleDashboard);
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) refreshVisibleDashboard();
        });
        window.addEventListener('pagehide', function () {
            orderEvents?.close();
            orderEvents = null;
        });

    });
</script>

@endsection

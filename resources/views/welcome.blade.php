@extends('layouts.app')

@section('title', config('app.name') . ' — Track Your INR Expenses')

@section('content')
<div class="py-4 py-lg-5">
    <div class="row align-items-center g-5">
        <div class="col-lg-6">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-3">
                <i class="bi bi-shield-check me-1"></i>Personal Finance Made Simple
            </span>
            <h1 class="display-5 fw-bold mb-3">
                Smart INR Expense Tracking, Budgets &amp; Insights
            </h1>
            <p class="lead text-muted mb-4">
                Track daily spending across UPI, Cash, Cards, and Bank Transfers. Visualize trends with interactive charts, stay ahead of monthly budgets, and automate recurring bills.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">
                    <i class="bi bi-person-plus me-2"></i>Get Started Free
                </a>
                <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg px-4">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </a>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <i class="bi bi-graph-up-arrow text-primary fs-3 mb-2 d-block"></i>
                            <h5 class="fw-bold">Visual Analytics</h5>
                            <p class="text-muted small mb-0">Category donut charts and 6-month spending trends powered by Chart.js.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <i class="bi bi-pie-chart text-success fs-3 mb-2 d-block"></i>
                            <h5 class="fw-bold">Smart Budgets</h5>
                            <p class="text-muted small mb-0">Set monthly category limits with instant 80% warnings and 100% alerts.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <i class="bi bi-arrow-repeat text-info fs-3 mb-2 d-block"></i>
                            <h5 class="fw-bold">Recurring Bills</h5>
                            <p class="text-muted small mb-0">Automate rent, SIPs, and subscriptions with daily Laravel scheduling.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <i class="bi bi-filetype-csv text-warning fs-3 mb-2 d-block"></i>
                            <h5 class="fw-bold">CSV Export</h5>
                            <p class="text-muted small mb-0">Filter by date, category, or payment method and export clean CSV reports.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

use std::collections::{BTreeMap, HashMap};
use chrono::{Datelike, Duration, NaiveDate};
use crate::models::{
    BudgetUsage, CategoryBreakdown, DailySeriesPoint, PeriodSummaryRequest, PeriodSummaryResponse,
    PeriodTransaction, WalletBreakdown,
};

fn round1(val: f64) -> f64 {
    (val * 10.0).round() / 10.0
}

fn extract_date(transacted_at: &str) -> Option<NaiveDate> {
    if transacted_at.len() >= 10 {
        NaiveDate::parse_from_str(&transacted_at[..10], "%Y-%m-%d").ok()
    } else {
        None
    }
}

pub fn period_bounds(period: &str, ref_date: NaiveDate) -> (NaiveDate, NaiveDate) {
    match period {
        "daily" => (ref_date, ref_date),
        "weekly" => {
            let days_from_mon = ref_date.weekday().num_days_from_monday() as i64;
            let start = ref_date - Duration::days(days_from_mon);
            let end = start + Duration::days(6);
            (start, end)
        }
        _ => {
            // monthly
            let start = NaiveDate::from_ymd_opt(ref_date.year(), ref_date.month(), 1).unwrap_or(ref_date);
            let next_month = if ref_date.month() == 12 {
                NaiveDate::from_ymd_opt(ref_date.year() + 1, 1, 1)
            } else {
                NaiveDate::from_ymd_opt(ref_date.year(), ref_date.month() + 1, 1)
            }
            .unwrap_or(ref_date);
            let end = next_month - Duration::days(1);
            (start, end)
        }
    }
}

fn sum_income_expense(txs: &[PeriodTransaction]) -> (i64, i64) {
    let mut income = 0i64;
    let mut expense = 0i64;
    for tx in txs {
        match tx.tx_type.as_str() {
            "income" => income += tx.amount,
            "expense" => expense += tx.amount,
            _ => {} // "transfer" MUST be excluded
        }
    }
    (income, expense)
}

fn calc_delta(curr: i64, prev: i64) -> Option<f64> {
    if prev <= 0 {
        None
    } else {
        Some(round1(((curr - prev) as f64 / prev as f64) * 100.0))
    }
}

pub fn compute_period_summary(req: &PeriodSummaryRequest) -> PeriodSummaryResponse {
    let ref_date = NaiveDate::parse_from_str(&req.reference_date, "%Y-%m-%d")
        .unwrap_or_else(|_| chrono::Utc::now().with_timezone(&chrono_tz::Asia::Jakarta).date_naive());
    let (start_date, end_date) = period_bounds(&req.period, ref_date);
    let total_days = ((end_date - start_date).num_days() + 1).max(1);

    let (total_income, total_expense) = sum_income_expense(&req.current_transactions);
    let (previous_income, previous_expense) = sum_income_expense(&req.previous_transactions);
    let net_balance = total_income - total_expense;
    let daily_average_expense = total_expense / total_days;

    let savings_rate_percent = if total_income > 0 {
        round1(((total_income - total_expense) as f64 / total_income as f64) * 100.0)
    } else {
        0.0
    };

    // Daily series
    let mut daily_map: BTreeMap<NaiveDate, (i64, i64)> = BTreeMap::new();
    let mut d = start_date;
    while d <= end_date {
        daily_map.insert(d, (0, 0));
        d += Duration::days(1);
    }

    // Category & Wallet maps
    let mut cat_map: HashMap<(Option<i64>, String), (i64, usize)> = HashMap::new();
    let mut wallet_map: HashMap<i64, (i64, i64)> = HashMap::new();
    let mut expense_by_cat: HashMap<i64, i64> = HashMap::new();

    for tx in &req.current_transactions {
        if tx.tx_type != "income" && tx.tx_type != "expense" {
            continue;
        }
        if let Some(tx_date) = extract_date(&tx.transacted_at) {
            if let Some(entry) = daily_map.get_mut(&tx_date) {
                if tx.tx_type == "income" {
                    entry.0 += tx.amount;
                } else {
                    entry.1 += tx.amount;
                }
            }
        }

        let c_entry = cat_map
            .entry((tx.category_id, tx.tx_type.clone()))
            .or_insert((0, 0));
        c_entry.0 += tx.amount;
        c_entry.1 += 1;

        let w_entry = wallet_map.entry(tx.wallet_id).or_insert((0, 0));
        if tx.tx_type == "income" {
            w_entry.0 += tx.amount;
        } else {
            w_entry.1 += tx.amount;
            if let Some(cid) = tx.category_id {
                *expense_by_cat.entry(cid).or_insert(0) += tx.amount;
            }
        }
    }

    let daily_series = daily_map
        .into_iter()
        .map(|(date, (inc, exp))| DailySeriesPoint {
            date: date.format("%Y-%m-%d").to_string(),
            income: inc,
            expense: exp,
            net: inc - exp,
        })
        .collect();

    let mut category_breakdown: Vec<CategoryBreakdown> = cat_map
        .into_iter()
        .map(|((category_id, tx_type), (total, count))| {
            let denom = if tx_type == "income" {
                total_income
            } else {
                total_expense
            };
            let percentage = if denom > 0 {
                round1((total as f64 / denom as f64) * 100.0)
            } else {
                0.0
            };
            CategoryBreakdown {
                category_id,
                tx_type,
                total,
                percentage,
                count,
            }
        })
        .collect();
    category_breakdown.sort_by(|a, b| b.total.cmp(&a.total));

    let mut wallet_breakdown: Vec<WalletBreakdown> = wallet_map
        .into_iter()
        .map(|(wallet_id, (income, expense))| WalletBreakdown {
            wallet_id,
            income,
            expense,
            net: income - expense,
        })
        .collect();
    wallet_breakdown.sort_by_key(|w| w.wallet_id);

    let budget_usage = req
        .budgets
        .iter()
        .map(|b| {
            let spent = *expense_by_cat.get(&b.category_id).unwrap_or(&0);
            let remaining = b.limit_amount - spent;
            let usage_percent = if b.limit_amount > 0 {
                round1((spent as f64 / b.limit_amount as f64) * 100.0)
            } else {
                0.0
            };
            BudgetUsage {
                category_id: b.category_id,
                limit_amount: b.limit_amount,
                spent_amount: spent,
                remaining_amount: remaining,
                usage_percent,
                is_over_budget: spent > b.limit_amount,
            }
        })
        .collect();

    PeriodSummaryResponse {
        period: req.period.clone(),
        start_date: start_date.format("%Y-%m-%d").to_string(),
        end_date: end_date.format("%Y-%m-%d").to_string(),
        total_income,
        total_expense,
        net_balance,
        daily_average_expense,
        savings_rate_percent,
        previous_income,
        previous_expense,
        income_delta_percent: calc_delta(total_income, previous_income),
        expense_delta_percent: calc_delta(total_expense, previous_expense),
        daily_series,
        category_breakdown,
        wallet_breakdown,
        budget_usage,
    }
}

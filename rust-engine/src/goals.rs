use chrono::NaiveDate;
use crate::models::{GoalItemSummary, GoalSummaryRequest, GoalSummaryResponse};

fn round1(val: f64) -> f64 {
    (val * 10.0).round() / 10.0
}

pub fn compute_goals_summary(req: &GoalSummaryRequest) -> GoalSummaryResponse {
    let ref_date = req
        .reference_date
        .as_deref()
        .and_then(|s| NaiveDate::parse_from_str(s, "%Y-%m-%d").ok())
        .unwrap_or_else(|| chrono::Utc::now().with_timezone(&chrono_tz::Asia::Jakarta).date_naive());

    let mut total_collected = 0i64;
    let mut total_remaining = 0i64;
    let mut items = Vec::with_capacity(req.goals.len());

    for g in &req.goals {
        let remaining_amount = (g.target_amount - g.current_amount).max(0);
        let progress_percent = if g.target_amount > 0 {
            round1(((g.current_amount as f64 / g.target_amount as f64) * 100.0).min(100.0).max(0.0))
        } else if g.status == "completed" {
            100.0
        } else {
            0.0
        };

        total_collected += g.current_amount.max(0);
        total_remaining += remaining_amount;

        let days_remaining = g
            .target_date
            .as_deref()
            .and_then(|s| NaiveDate::parse_from_str(s, "%Y-%m-%d").ok())
            .map(|td| (td - ref_date).num_days());

        let (recommended_daily, recommended_weekly, recommended_monthly) =
            if remaining_amount > 0 {
                if let Some(days) = days_remaining {
                    let effective_days = days.max(1);
                    let daily = (remaining_amount + effective_days - 1) / effective_days;
                    let weeks = ((effective_days as f64) / 7.0).ceil().max(1.0) as i64;
                    let weekly = (remaining_amount + weeks - 1) / weeks;
                    let months = ((effective_days as f64) / 30.0).ceil().max(1.0) as i64;
                    let monthly = (remaining_amount + months - 1) / months;
                    (Some(daily), Some(weekly), Some(monthly))
                } else {
                    (None, None, None)
                }
            } else {
                (Some(0), Some(0), Some(0))
            };

        items.push(GoalItemSummary {
            id: g.id,
            target_amount: g.target_amount,
            current_amount: g.current_amount,
            remaining_amount,
            progress_percent,
            days_remaining,
            recommended_daily,
            recommended_weekly,
            recommended_monthly,
        });
    }

    GoalSummaryResponse {
        total_collected,
        total_remaining,
        items,
    }
}

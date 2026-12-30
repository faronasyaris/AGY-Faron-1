use chrono::NaiveDate;
use crate::models::{DebtItemSummary, DebtSummaryRequest, DebtSummaryResponse};

fn round1(val: f64) -> f64 {
    (val * 10.0).round() / 10.0
}

pub fn compute_debts_summary(req: &DebtSummaryRequest) -> DebtSummaryResponse {
    let ref_date = req
        .reference_date
        .as_deref()
        .and_then(|s| NaiveDate::parse_from_str(s, "%Y-%m-%d").ok())
        .unwrap_or_else(|| chrono::Utc::now().with_timezone(&chrono_tz::Asia::Jakarta).date_naive());

    let mut total_active_payable = 0i64;
    let mut total_active_receivable = 0i64;
    let mut overdue_count = 0usize;
    let mut items = Vec::with_capacity(req.debts.len());

    for d in &req.debts {
        let remaining_amount = (d.total_amount - d.paid_amount).max(0);
        let progress_percent = if d.total_amount > 0 {
            round1(((d.paid_amount as f64 / d.total_amount as f64) * 100.0).min(100.0).max(0.0))
        } else if d.status == "paid" {
            100.0
        } else {
            0.0
        };

        let is_paid = d.status == "paid" || remaining_amount == 0;
        let remaining_installments = d
            .total_installments
            .map(|tot| (tot - d.paid_installments).max(0));

        let estimated_per_installment = match remaining_installments {
            Some(rem_inst) if rem_inst > 0 && remaining_amount > 0 => {
                Some((remaining_amount + rem_inst as i64 - 1) / rem_inst as i64)
            }
            _ => None,
        };

        let due_status = if is_paid {
            "paid".to_string()
        } else {
            let target_due = d
                .next_due_date
                .as_deref()
                .or(d.due_date.as_deref())
                .and_then(|s| NaiveDate::parse_from_str(s, "%Y-%m-%d").ok());

            match target_due {
                Some(due) => {
                    let diff = (due - ref_date).num_days();
                    if diff < 0 {
                        overdue_count += 1;
                        "overdue".to_string()
                    } else if diff <= 3 {
                        "due_soon".to_string()
                    } else {
                        "on_track".to_string()
                    }
                }
                None => "on_track".to_string(),
            }
        };

        if !is_paid {
            if d.debt_type == "payable" {
                total_active_payable += remaining_amount;
            } else if d.debt_type == "receivable" {
                total_active_receivable += remaining_amount;
            }
        }

        items.push(DebtItemSummary {
            id: d.id,
            debt_type: d.debt_type.clone(),
            total_amount: d.total_amount,
            paid_amount: d.paid_amount,
            remaining_amount,
            progress_percent,
            paid_installments: d.paid_installments,
            total_installments: d.total_installments,
            remaining_installments,
            estimated_per_installment,
            due_status,
        });
    }

    DebtSummaryResponse {
        total_active_payable,
        total_active_receivable,
        net_position: total_active_receivable - total_active_payable,
        overdue_count,
        items,
    }
}

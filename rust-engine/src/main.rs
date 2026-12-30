mod debts;
mod goals;
mod models;
mod period;
mod voice;

use axum::{
    routing::{get, post},
    Json, Router,
};
use models::{
    DebtSummaryRequest, DebtSummaryResponse, GoalSummaryRequest, GoalSummaryResponse,
    HealthResponse, PeriodSummaryRequest, PeriodSummaryResponse, VoiceParseRequest,
    VoiceParseResponse,
};
use tower_http::cors::CorsLayer;

async fn health() -> Json<HealthResponse> {
    Json(HealthResponse {
        status: "ok",
        service: "cakeku-rust-engine",
        timezone: "Asia/Jakarta",
    })
}

async fn summary_period(
    Json(payload): Json<PeriodSummaryRequest>,
) -> Json<PeriodSummaryResponse> {
    Json(period::compute_period_summary(&payload))
}

async fn summary_debts(Json(payload): Json<DebtSummaryRequest>) -> Json<DebtSummaryResponse> {
    Json(debts::compute_debts_summary(&payload))
}

async fn summary_goals(Json(payload): Json<GoalSummaryRequest>) -> Json<GoalSummaryResponse> {
    Json(goals::compute_goals_summary(&payload))
}

async fn voice_parse(Json(payload): Json<VoiceParseRequest>) -> Json<VoiceParseResponse> {
    Json(voice::parse_voice_transcript(&payload))
}

#[tokio::main]
async fn main() {
    let app = Router::new()
        .route("/health", get(health))
        .route("/v1/summary/period", post(summary_period))
        .route("/v1/summary/debts", post(summary_debts))
        .route("/v1/summary/goals", post(summary_goals))
        .route("/v1/voice/parse", post(voice_parse))
        .layer(CorsLayer::permissive());

    let addr = std::env::var("RUST_ENGINE_ADDR").unwrap_or_else(|_| "127.0.0.1:8081".to_string());
    println!("Cakeku Rust Engine listening on {}", addr);
    let listener = tokio::net::TcpListener::bind(&addr).await.unwrap();
    axum::serve(listener, app).await.unwrap();
}

#[cfg(test)]
mod tests {
    use super::*;
    use models::*;

    fn sample_categories() -> Vec<VoiceCategoryInput> {
        vec![
            VoiceCategoryInput {
                id: 1,
                name: "Makan & Minum".to_string(),
                cat_type: "expense".to_string(),
                keywords: vec!["kopi".to_string(), "makan".to_string(), "nasi".to_string()],
            },
            VoiceCategoryInput {
                id: 2,
                name: "Transportasi".to_string(),
                cat_type: "expense".to_string(),
                keywords: vec!["gojek".to_string(), "bensin".to_string(), "parkir".to_string()],
            },
            VoiceCategoryInput {
                id: 3,
                name: "Gaji".to_string(),
                cat_type: "income".to_string(),
                keywords: vec!["gaji".to_string(), "bonus".to_string()],
            },
        ]
    }

    fn sample_wallets() -> Vec<VoiceWalletInput> {
        vec![
            VoiceWalletInput {
                id: 10,
                name: "Tunai".to_string(),
                wallet_type: "cash".to_string(),
            },
            VoiceWalletInput {
                id: 11,
                name: "BCA".to_string(),
                wallet_type: "bank".to_string(),
            },
            VoiceWalletInput {
                id: 12,
                name: "QRIS / GoPay".to_string(),
                wallet_type: "ewallet".to_string(),
            },
        ]
    }

    fn parse(transcript: &str, speech_conf: Option<f32>) -> VoiceParseResponse {
        voice::parse_voice_transcript(&VoiceParseRequest {
            transcript: transcript.to_string(),
            speech_confidence: speech_conf,
            categories: sample_categories(),
            wallets: sample_wallets(),
            default_wallet_id: Some(10),
        })
    }

    #[test]
    fn test_period_excludes_transfer_and_uses_wib_bounds() {
        let req = PeriodSummaryRequest {
            period: "weekly".to_string(),
            reference_date: "2026-12-30".to_string(), // Wednesday
            current_transactions: vec![
                PeriodTransaction {
                    id: 1,
                    tx_type: "income".to_string(),
                    amount: 500_000,
                    category_id: Some(3),
                    wallet_id: 11,
                    transacted_at: "2026-12-28 23:30:00".to_string(),
                },
                PeriodTransaction {
                    id: 2,
                    tx_type: "expense".to_string(),
                    amount: 100_000,
                    category_id: Some(1),
                    wallet_id: 10,
                    transacted_at: "2026-12-30 12:00:00".to_string(),
                },
                PeriodTransaction {
                    id: 3,
                    tx_type: "transfer".to_string(),
                    amount: 250_000,
                    category_id: None,
                    wallet_id: 11,
                    transacted_at: "2026-12-30 13:00:00".to_string(),
                },
            ],
            previous_transactions: vec![],
            budgets: vec![BudgetInput {
                category_id: 1,
                limit_amount: 200_000,
            }],
        };

        let res = period::compute_period_summary(&req);
        assert_eq!(res.start_date, "2026-12-28"); // Monday
        assert_eq!(res.end_date, "2027-01-03"); // Sunday
        assert_eq!(res.total_income, 500_000);
        assert_eq!(res.total_expense, 100_000);
        assert_eq!(res.net_balance, 400_000);
        assert_eq!(res.savings_rate_percent, 80.0);
        assert_eq!(res.budget_usage[0].spent_amount, 100_000);
        assert_eq!(res.budget_usage[0].usage_percent, 50.0);
    }

    #[test]
    fn test_debts_installment_progress_and_due_status() {
        let req = DebtSummaryRequest {
            reference_date: Some("2026-12-30".to_string()),
            debts: vec![
                DebtInput {
                    id: 1,
                    debt_type: "payable".to_string(),
                    total_amount: 1_200_000,
                    paid_amount: 300_000,
                    installment_period: "monthly".to_string(),
                    total_installments: Some(4),
                    paid_installments: 1,
                    due_date: Some("2027-03-30".to_string()),
                    next_due_date: Some("2027-01-01".to_string()), // 2 days -> due_soon
                    status: "partial".to_string(),
                },
                DebtInput {
                    id: 2,
                    debt_type: "receivable".to_string(),
                    total_amount: 500_000,
                    paid_amount: 0,
                    installment_period: "once".to_string(),
                    total_installments: None,
                    paid_installments: 0,
                    due_date: Some("2026-12-25".to_string()), // overdue
                    next_due_date: None,
                    status: "unpaid".to_string(),
                },
            ],
        };

        let res = debts::compute_debts_summary(&req);
        assert_eq!(res.total_active_payable, 900_000);
        assert_eq!(res.total_active_receivable, 500_000);
        assert_eq!(res.net_position, -400_000);
        assert_eq!(res.overdue_count, 1);
        assert_eq!(res.items[0].progress_percent, 25.0);
        assert_eq!(res.items[0].due_status, "due_soon");
        assert_eq!(res.items[0].estimated_per_installment, Some(300_000));
        assert_eq!(res.items[1].due_status, "overdue");
    }

    #[test]
    fn test_goals_projection_engine() {
        let req = GoalSummaryRequest {
            reference_date: Some("2026-12-30".to_string()),
            goals: vec![GoalInput {
                id: 1,
                target_amount: 3_000_000,
                current_amount: 1_500_000,
                target_date: Some("2027-01-29".to_string()), // 30 days
                status: "active".to_string(),
            }],
        };

        let res = goals::compute_goals_summary(&req);
        assert_eq!(res.total_collected, 1_500_000);
        assert_eq!(res.total_remaining, 1_500_000);
        assert_eq!(res.items[0].progress_percent, 50.0);
        assert_eq!(res.items[0].days_remaining, Some(30));
        assert_eq!(res.items[0].recommended_daily, Some(50_000));
    }

    // --- 15+ Voice Parser Tests ---
    #[test]
    fn test_voice_1_basic_expense_ribu_auto_commit() {
        let r = parse("tadi beli kopi 25 ribu pakai qris", None);
        assert_eq!(r.tx_type, "expense");
        assert_eq!(r.amount, Some(25_000));
        assert_eq!(r.wallet_id, Some(12));
        assert_eq!(r.category_id, Some(1));
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_2_speech_confidence_zero_ignored() {
        let r = parse("beli makan 30rb tunai", Some(0.0));
        assert!(!r.low_speech_confidence);
        assert_eq!(r.amount, Some(30_000));
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_3_low_speech_confidence_blocks_auto_commit() {
        let r = parse("beli makan 30rb tunai", Some(0.55));
        assert!(r.low_speech_confidence);
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_4_stt_kris_normalized_to_qris() {
        let r = parse("bayar parkir 5k pakai kris", None);
        assert!(r.normalized_transcript.contains("qris"));
        assert_eq!(r.amount, Some(5_000));
        assert_eq!(r.wallet_id, Some(12));
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_5_quantity_vs_price_separation() {
        let r = parse("beli 2 kopi 30 ribu", None);
        assert_eq!(r.amount, Some(30_000));
        assert!(!r.multiple_amounts_detected);
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_6_multiple_amounts_blocks_auto_commit() {
        let r = parse("beli kopi 25 ribu sama makan 40 ribu", None);
        assert!(r.multiple_amounts_detected);
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_7_over_1_million_requires_confirmation() {
        let r = parse("terima gaji 5 juta masuk bca", None);
        assert_eq!(r.tx_type, "income");
        assert_eq!(r.amount, Some(5_000_000));
        assert_eq!(r.wallet_id, Some(11));
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_8_decimal_juta() {
        let r = parse("bayar tagihan 1,5 juta bca", None);
        assert_eq!(r.amount, Some(1_500_000));
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_9_indonesian_words_dua_ratus_lima_puluh_ribu() {
        let r = parse("beli bensin dua ratus lima puluh ribu tunai", None);
        assert_eq!(r.amount, Some(250_000));
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_10_indonesian_words_satu_setengah_juta() {
        let r = parse("terima bonus satu setengah juta", None);
        assert_eq!(r.tx_type, "income");
        assert_eq!(r.amount, Some(1_500_000));
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_11_rp_formatted_dots() {
        let r = parse("makan siang Rp 45.000", None);
        assert_eq!(r.amount, Some(45_000));
        assert!(r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_12_type_ambiguous_no_keywords() {
        let r = parse("kopi 20 ribu", None);
        assert!(!r.type_ambiguous); // "kopi" is expense keyword
        let r2 = parse("20 ribu", None);
        assert!(r2.type_ambiguous);
        assert!(!r2.auto_commit_eligible);
    }

    #[test]
    fn test_voice_13_type_ambiguous_conflicting_keywords() {
        let r = parse("terima gaji buat beli kopi 50 ribu", None);
        assert!(r.type_ambiguous);
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_14_missing_amount() {
        let r = parse("tadi beli kopi pakai qris", None);
        assert_eq!(r.amount, None);
        assert!(!r.auto_commit_eligible);
    }

    #[test]
    fn test_voice_15_amount_below_500_blocked() {
        let r = parse("beli permen 200", None);
        assert_eq!(r.amount, None);
        assert!(!r.auto_commit_eligible);
    }
}

use serde::{Deserialize, Serialize};

#[derive(Debug, Serialize)]
pub struct HealthResponse {
    pub status: &'static str,
    pub service: &'static str,
    pub timezone: &'static str,
}

// ==================== PERIOD SUMMARY ====================

#[derive(Debug, Deserialize, Clone)]
pub struct PeriodTransaction {
    pub id: i64,
    #[serde(rename = "type")]
    pub tx_type: String, // "income" | "expense" | "transfer"
    pub amount: i64,
    pub category_id: Option<i64>,
    pub wallet_id: i64,
    pub transacted_at: String, // ISO-8601 or "YYYY-MM-DD HH:MM:SS" in Asia/Jakarta
}

#[derive(Debug, Deserialize, Clone)]
pub struct BudgetInput {
    pub category_id: i64,
    pub limit_amount: i64,
}

#[derive(Debug, Deserialize)]
pub struct PeriodSummaryRequest {
    pub period: String, // "daily" | "weekly" | "monthly"
    pub reference_date: String, // "YYYY-MM-DD" in Asia/Jakarta
    pub current_transactions: Vec<PeriodTransaction>,
    #[serde(default)]
    pub previous_transactions: Vec<PeriodTransaction>,
    #[serde(default)]
    pub budgets: Vec<BudgetInput>,
}

#[derive(Debug, Serialize, Clone)]
pub struct DailySeriesPoint {
    pub date: String,
    pub income: i64,
    pub expense: i64,
    pub net: i64,
}

#[derive(Debug, Serialize, Clone)]
pub struct CategoryBreakdown {
    pub category_id: Option<i64>,
    #[serde(rename = "type")]
    pub tx_type: String,
    pub total: i64,
    pub percentage: f64,
    pub count: usize,
}

#[derive(Debug, Serialize, Clone)]
pub struct WalletBreakdown {
    pub wallet_id: i64,
    pub income: i64,
    pub expense: i64,
    pub net: i64,
}

#[derive(Debug, Serialize, Clone)]
pub struct BudgetUsage {
    pub category_id: i64,
    pub limit_amount: i64,
    pub spent_amount: i64,
    pub remaining_amount: i64,
    pub usage_percent: f64,
    pub is_over_budget: bool,
}

#[derive(Debug, Serialize)]
pub struct PeriodSummaryResponse {
    pub period: String,
    pub start_date: String,
    pub end_date: String,
    pub total_income: i64,
    pub total_expense: i64,
    pub net_balance: i64,
    pub daily_average_expense: i64,
    pub savings_rate_percent: f64,
    pub previous_income: i64,
    pub previous_expense: i64,
    pub income_delta_percent: Option<f64>,
    pub expense_delta_percent: Option<f64>,
    pub daily_series: Vec<DailySeriesPoint>,
    pub category_breakdown: Vec<CategoryBreakdown>,
    pub wallet_breakdown: Vec<WalletBreakdown>,
    pub budget_usage: Vec<BudgetUsage>,
}

// ==================== DEBTS SUMMARY ====================

#[derive(Debug, Deserialize, Clone)]
pub struct DebtInput {
    pub id: i64,
    #[serde(rename = "type")]
    pub debt_type: String, // "payable" | "receivable"
    pub total_amount: i64,
    pub paid_amount: i64,
    pub installment_period: String, // "once" | "weekly" | "monthly"
    pub total_installments: Option<i32>,
    pub paid_installments: i32,
    pub due_date: Option<String>,      // "YYYY-MM-DD"
    pub next_due_date: Option<String>, // "YYYY-MM-DD"
    pub status: String,                // "unpaid" | "partial" | "paid"
}

#[derive(Debug, Deserialize)]
pub struct DebtSummaryRequest {
    pub reference_date: Option<String>, // "YYYY-MM-DD" in Asia/Jakarta
    pub debts: Vec<DebtInput>,
}

#[derive(Debug, Serialize)]
pub struct DebtItemSummary {
    pub id: i64,
    #[serde(rename = "type")]
    pub debt_type: String,
    pub total_amount: i64,
    pub paid_amount: i64,
    pub remaining_amount: i64,
    pub progress_percent: f64,
    pub paid_installments: i32,
    pub total_installments: Option<i32>,
    pub remaining_installments: Option<i32>,
    pub estimated_per_installment: Option<i64>,
    pub due_status: String, // "on_track" | "due_soon" | "overdue" | "paid"
}

#[derive(Debug, Serialize)]
pub struct DebtSummaryResponse {
    pub total_active_payable: i64,
    pub total_active_receivable: i64,
    pub net_position: i64, // receivable - payable
    pub overdue_count: usize,
    pub items: Vec<DebtItemSummary>,
}

// ==================== SAVINGS GOALS ====================

#[derive(Debug, Deserialize, Clone)]
pub struct GoalInput {
    pub id: i64,
    pub target_amount: i64,
    pub current_amount: i64,
    pub target_date: Option<String>, // "YYYY-MM-DD"
    pub status: String,              // "active" | "completed"
}

#[derive(Debug, Deserialize)]
pub struct GoalSummaryRequest {
    pub reference_date: Option<String>, // "YYYY-MM-DD"
    pub goals: Vec<GoalInput>,
}

#[derive(Debug, Serialize)]
pub struct GoalItemSummary {
    pub id: i64,
    pub target_amount: i64,
    pub current_amount: i64,
    pub remaining_amount: i64,
    pub progress_percent: f64,
    pub days_remaining: Option<i64>,
    pub recommended_daily: Option<i64>,
    pub recommended_weekly: Option<i64>,
    pub recommended_monthly: Option<i64>,
}

#[derive(Debug, Serialize)]
pub struct GoalSummaryResponse {
    pub total_collected: i64,
    pub total_remaining: i64,
    pub items: Vec<GoalItemSummary>,
}

// ==================== VOICE PARSER ====================

#[derive(Debug, Deserialize, Clone)]
pub struct VoiceCategoryInput {
    pub id: i64,
    pub name: String,
    #[serde(rename = "type")]
    pub cat_type: String, // "income" | "expense"
    #[serde(default)]
    pub keywords: Vec<String>,
}

#[derive(Debug, Deserialize, Clone)]
pub struct VoiceWalletInput {
    pub id: i64,
    pub name: String,
    #[serde(rename = "type")]
    pub wallet_type: String, // "cash" | "bank" | "ewallet"
}

#[derive(Debug, Deserialize)]
pub struct VoiceParseRequest {
    pub transcript: String,
    pub speech_confidence: Option<f32>,
    #[serde(default)]
    pub categories: Vec<VoiceCategoryInput>,
    #[serde(default)]
    pub wallets: Vec<VoiceWalletInput>,
    pub default_wallet_id: Option<i64>,
}

#[derive(Debug, Serialize)]
pub struct VoiceParseResponse {
    pub normalized_transcript: String,
    #[serde(rename = "type")]
    pub tx_type: String, // "income" | "expense"
    pub amount: Option<i64>,
    pub category_id: Option<i64>,
    pub category_name: Option<String>,
    pub wallet_id: Option<i64>,
    pub wallet_name: Option<String>,
    pub note: String,
    pub parser_confidence: f32,
    pub speech_confidence: Option<f32>,
    pub low_speech_confidence: bool,
    pub type_ambiguous: bool,
    pub multiple_amounts_detected: bool,
    pub auto_commit_eligible: bool,
    pub warnings: Vec<String>,
}

use regex::Regex;
use std::sync::OnceLock;
use crate::models::{VoiceParseRequest, VoiceParseResponse};

fn re_rp_dots() -> &'static Regex {
    static RE: OnceLock<Regex> = OnceLock::new();
    RE.get_or_init(|| {
        Regex::new(r"(?i)(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+)(?:\s*(ribu|rb|k|juta|jt|m|ratus))?\b")
            .unwrap()
    })
}

fn re_num_unit() -> &'static Regex {
    static RE: OnceLock<Regex> = OnceLock::new();
    RE.get_or_init(|| {
        Regex::new(r"(?i)(?:rp\.?\s*)?(\d+(?:[.,]\d+)?)\s*(ribu|rb|k|juta|jt|m|ratus)?\b").unwrap()
    })
}

fn normalize_text(raw: &str) -> String {
    let mut s = raw.to_lowercase();
    // STT variations
    s = s.replace("kris", "qris");
    s = s.replace("go pay", "gopay");
    s = s.replace("go-pay", "gopay");
    s = s.replace("top up", "topup");

    // Remove common filler words as whole words
    let fillers = [
        "eh", "tadi", "barusan", "nih", "dong", "ya", "sih", "tuh", "anu", "kayak", "gitu",
    ];
    let tokens: Vec<&str> = s
        .split_whitespace()
        .filter(|w| !fillers.contains(w))
        .collect();
    tokens.join(" ")
}

fn word_to_number(word: &str) -> Option<i64> {
    match word {
        "nol" => Some(0),
        "satu" | "se" => Some(1),
        "dua" => Some(2),
        "tiga" => Some(3),
        "empat" => Some(4),
        "lima" => Some(5),
        "enam" => Some(6),
        "tujuh" => Some(7),
        "delapan" => Some(8),
        "sembilan" => Some(9),
        "sepuluh" => Some(10),
        "sebelas" => Some(11),
        "seratus" => Some(100),
        "seribu" => Some(1_000),
        "sejuta" => Some(1_000_000),
        _ => None,
    }
}

/// Parse Indonesian number words like "dua ratus lima puluh ribu", "satu setengah juta"
fn extract_word_amounts(text: &str) -> Vec<i64> {
    let mut results = Vec::new();
    let tokens: Vec<&str> = text.split_whitespace().collect();
    let mut i = 0;

    while i < tokens.len() {
        let t = tokens[i];
        let is_num_word = word_to_number(t).is_some()
            || t == "setengah"
            || t == "puluh"
            || t == "belas"
            || t == "ratus";

        if !is_num_word {
            i += 1;
            continue;
        }

        let mut acc: f64 = 0.0;
        let mut pending_digit: f64 = 0.0;
        let mut total: f64 = 0.0;
        let mut has_unit_multiplier = false;
        let mut j = i;

        while j < tokens.len() {
            let w = tokens[j];
            if let Some(v) = word_to_number(w) {
                if v == 1_000 {
                    let group = acc + pending_digit;
                    total += (if group == 0.0 { 1.0 } else { group }) * 1_000.0;
                    acc = 0.0;
                    pending_digit = 0.0;
                    has_unit_multiplier = true;
                } else if v == 1_000_000 {
                    let group = acc + pending_digit;
                    total += (if group == 0.0 { 1.0 } else { group }) * 1_000_000.0;
                    acc = 0.0;
                    pending_digit = 0.0;
                    has_unit_multiplier = true;
                } else if v == 100 {
                    acc += (if pending_digit == 0.0 { 1.0 } else { pending_digit }) * 100.0;
                    pending_digit = 0.0;
                } else {
                    if pending_digit > 0.0 {
                        acc += pending_digit;
                    }
                    pending_digit = v as f64;
                }
            } else if w == "belas" {
                acc += pending_digit + 10.0;
                pending_digit = 0.0;
            } else if w == "puluh" {
                acc += (if pending_digit == 0.0 { 1.0 } else { pending_digit }) * 10.0;
                pending_digit = 0.0;
            } else if w == "ratus" {
                acc += (if pending_digit == 0.0 { 1.0 } else { pending_digit }) * 100.0;
                pending_digit = 0.0;
            } else if w == "setengah" {
                pending_digit += 0.5;
            } else if w == "ribu" || w == "rb" {
                let group = acc + pending_digit;
                total += (if group == 0.0 { 1.0 } else { group }) * 1_000.0;
                acc = 0.0;
                pending_digit = 0.0;
                has_unit_multiplier = true;
            } else if w == "juta" || w == "jt" {
                let group = acc + pending_digit;
                total += (if group == 0.0 { 1.0 } else { group }) * 1_000_000.0;
                acc = 0.0;
                pending_digit = 0.0;
                has_unit_multiplier = true;
            } else {
                break;
            }
            j += 1;
        }

        let final_val = (total + acc + pending_digit).round() as i64;
        if has_unit_multiplier && final_val >= 500 {
            results.push(final_val);
        }
        i = j.max(i + 1);
    }

    results
}

fn extract_digit_amounts(text: &str) -> Vec<i64> {
    let mut amounts = Vec::new();
    let mut covered_ranges: Vec<(usize, usize)> = Vec::new();

    // First pass: formatted numbers like 45.000 or 1.500.000
    for cap in re_rp_dots().captures_iter(text) {
        let m = cap.get(0).unwrap();
        let num_str = cap.get(1).unwrap().as_str().replace(['.', ','], "");
        if let Ok(base) = num_str.parse::<i64>() {
            let mult = match cap.get(2).map(|u| u.as_str().to_lowercase()).as_deref() {
                Some("ribu") | Some("rb") | Some("k") => 1_000,
                Some("juta") | Some("jt") | Some("m") => 1_000_000,
                Some("ratus") => 100,
                _ => 1,
            };
            let val = base * mult;
            if val >= 500 {
                amounts.push(val);
                covered_ranges.push((m.start(), m.end()));
            }
        }
    }

    // Second pass: numbers with decimals or units like "25 ribu", "25rb", "1,5 juta", "50000"
    for cap in re_num_unit().captures_iter(text) {
        let m = cap.get(0).unwrap();
        if covered_ranges
            .iter()
            .any(|&(s, e)| m.start() >= s && m.end() <= e)
        {
            continue;
        }

        let raw_num = cap.get(1).unwrap().as_str().replace(',', ".");
        let unit = cap.get(2).map(|u| u.as_str().to_lowercase());

        if let Ok(base) = raw_num.parse::<f64>() {
            let mult = match unit.as_deref() {
                Some("ribu") | Some("rb") | Some("k") => 1_000.0,
                Some("juta") | Some("jt") | Some("m") => 1_000_000.0,
                Some("ratus") => 100.0,
                _ => 1.0,
            };
            let val = (base * mult).round() as i64;
            // Ignore small bare numbers (< 500) without unit — they are quantities like "beli 2 kopi"
            if unit.is_some() || val >= 500 {
                amounts.push(val);
            }
        }
    }

    amounts
}

pub fn parse_voice_transcript(req: &VoiceParseRequest) -> VoiceParseResponse {
    let normalized = normalize_text(&req.transcript);
    let mut warnings: Vec<String> = Vec::new();

    // 1. Speech confidence handling
    let low_speech_confidence = match req.speech_confidence {
        Some(c) if c > 0.0 && c < 0.70 => {
            warnings.push("Kejelasan suara rendah, mohon periksa kembali.".to_string());
            true
        }
        _ => false, // None or 0.0 -> ignore STT penalty
    };

    // 2. Strict type detection
    let income_kws = [
        "terima", "dapat", "gaji", "bonus", "pemasukan", "masuk", "dibayar", "jual", "hasil",
        "refund", "cashback", "thr", "komisi", "freelance",
    ];
    let expense_kws = [
        "beli", "bayar", "jajan", "makan", "minum", "belanja", "keluar", "pengeluaran",
        "ongkir", "parkir", "bensin", "isi", "topup", "langganan", "tagihan", "cicilan",
        "nonton", "ngopi", "kopi", "ojek", "gojek", "grab", "taksi", "tiket",
    ];

    let words: Vec<&str> = normalized.split_whitespace().collect();
    let has_income = words.iter().any(|w| income_kws.contains(w));
    let has_expense = words.iter().any(|w| expense_kws.contains(w));

    let (tx_type, type_ambiguous) = match (has_income, has_expense) {
        (true, false) => ("income".to_string(), false),
        (false, true) => ("expense".to_string(), false),
        (true, true) => {
            warnings.push("Pastikan transaksi ini pemasukan atau pengeluaran.".to_string());
            ("expense".to_string(), true)
        }
        (false, false) => {
            warnings.push("Pilih pemasukan atau pengeluaran untuk transaksi ini.".to_string());
            ("expense".to_string(), true)
        }
    };

    // 3. Amount extraction
    let mut amounts = extract_digit_amounts(&normalized);
    if amounts.is_empty() {
        amounts = extract_word_amounts(&normalized);
    }

    let multiple_amounts_detected = amounts.len() > 1;
    if multiple_amounts_detected {
        warnings.push("Ada lebih dari satu angka. Pastikan nominal yang dipakai sudah benar.".to_string());
    }

    let amount = amounts.first().copied();
    if amount.is_none() {
        warnings.push("Nominal belum terbaca. Isi angka nominal secara manual.".to_string());
    } else if let Some(amt) = amount {
        if amt > 1_000_000 {
            warnings.push("Nominal di atas Rp.1.000.000 perlu Anda periksa sebelum disimpan.".to_string());
        } else if amt < 500 {
            warnings.push("Nominal minimal Rp.500.".to_string());
        }
    }

    // 4. Wallet matching
    let mut matched_wallet_id = req.default_wallet_id;
    let mut matched_wallet_name: Option<String> = None;

    for w in &req.wallets {
        let w_lower = w.name.to_lowercase();
        if normalized.contains(&w_lower) {
            matched_wallet_id = Some(w.id);
            matched_wallet_name = Some(w.name.clone());
            break;
        }
    }

    if matched_wallet_name.is_none() {
        let alias_type = if normalized.contains("qris")
            || normalized.contains("gopay")
            || normalized.contains("ovo")
            || normalized.contains("dana")
            || normalized.contains("ewallet")
        {
            Some("ewallet")
        } else if normalized.contains("tunai") || normalized.contains("cash") {
            Some("cash")
        } else if normalized.contains("bca")
            || normalized.contains("mandiri")
            || normalized.contains("bri")
            || normalized.contains("bni")
            || normalized.contains("bank")
        {
            Some("bank")
        } else {
            None
        };

        if let Some(wt) = alias_type {
            if let Some(w) = req.wallets.iter().find(|w| w.wallet_type == wt) {
                matched_wallet_id = Some(w.id);
                matched_wallet_name = Some(w.name.clone());
            }
        }
    }

    if matched_wallet_name.is_none() {
        if let Some(def_id) = matched_wallet_id {
            matched_wallet_name = req
                .wallets
                .iter()
                .find(|w| w.id == def_id)
                .map(|w| w.name.clone());
        }
    }

    // 5. Category matching
    let mut matched_cat_id: Option<i64> = None;
    let mut matched_cat_name: Option<String> = None;

    for cat in req.categories.iter().filter(|c| c.cat_type == tx_type) {
        let c_lower = cat.name.to_lowercase();
        if normalized.contains(&c_lower)
            || cat
                .keywords
                .iter()
                .any(|kw| !kw.is_empty() && normalized.contains(&kw.to_lowercase()))
        {
            matched_cat_id = Some(cat.id);
            matched_cat_name = Some(cat.name.clone());
            break;
        }
    }

    // 6. Structural parser confidence
    let mut parser_confidence: f32 = 0.40;
    if amount.is_some() {
        parser_confidence += 0.30;
    }
    if !type_ambiguous {
        parser_confidence += 0.20;
    }
    if matched_cat_id.is_some() {
        parser_confidence += 0.05;
    }
    if matched_wallet_id.is_some() {
        parser_confidence += 0.05;
    }
    if multiple_amounts_detected {
        parser_confidence -= 0.30;
    }
    parser_confidence = parser_confidence.clamp(0.0, 1.0);

    // 7. Strict auto_commit_eligible check
    let amount_ok = matches!(amount, Some(a) if (500..=1_000_000).contains(&a));
    let auto_commit_eligible = amount_ok
        && !type_ambiguous
        && parser_confidence >= 0.90
        && !low_speech_confidence
        && warnings.is_empty();

    VoiceParseResponse {
        normalized_transcript: normalized,
        tx_type,
        amount,
        category_id: matched_cat_id,
        category_name: matched_cat_name,
        wallet_id: matched_wallet_id,
        wallet_name: matched_wallet_name,
        note: req.transcript.trim().to_string(),
        parser_confidence,
        speech_confidence: req.speech_confidence,
        low_speech_confidence,
        type_ambiguous,
        multiple_amounts_detected,
        auto_commit_eligible,
        warnings,
    }
}

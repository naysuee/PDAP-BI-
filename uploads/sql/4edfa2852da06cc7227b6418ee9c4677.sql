WITH tchr_info AS (
-- First script
    SELECT
	date_format(deal_date,"yyyy-MM") as perf_month,
	concat(year(deal_date), '-Q', quarter(deal_date)) as perf_quarter,
   --basic info
	tchr_id,
	real_name,
	demo_level,
	tchr_level,
	CASE WHEN sex = 'men' then 'M' else 'F' end as gender,
	is_prohibited,
	status,
   --status/date
	status_on_date,
	CASE WHEN status_off_date = '1970-01-01' THEN NULL ELSE status_off_date END AS status_off_date,
	CASE WHEN last_on_date = '1970-01-01' THEN NULL ELSE last_on_date END AS last_on_date,
	substring(status_on_date, 1, 7) as launch_cohort,
	src_details,
	CASE
		WHEN (status = 'off' OR status = 'hei')
		AND SUBSTRING(status_off_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1
		ELSE 0
	END AS attrition,
	CASE WHEN (CASE WHEN (status = 'off' OR status = 'hei') AND SUBSTRING(status_off_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1 ELSE NULL END) > 0 THEN substring(status_off_date, 1, 7) ELSE NULL END as attrition_cohort,
	CASE
		WHEN SUBSTRING(status_on_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1
		ELSE 0
	END AS launches_same_month,
	CASE
	    WHEN (SUBSTRING(last_on_date, 1, 7) = SUBSTRING(deal_date, 1, 7))
	    AND ((last_on_date > status_off_date) AND status_off_date <> '1970-01-01') THEN 1
		ELSE 0
	END AS returning_same_month,
	CASE
	    WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN 1
		ELSE 0
	END AS rt_counter_overall,
	CASE
	    WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN SUBSTRING(last_on_date, 1, 7)
		ELSE NULL 
	END AS rt_cohort_overall,
	CASE
        WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'
        ELSE 'TT'
    END AS tenure_90_days,
    CASE
        WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN
            CASE
                WHEN DATEDIFF(last_day(deal_date), last_on_date) <= 90 THEN 'RT-New'
                ELSE 'RT-Tenured'
            END
        ELSE
            CASE
                WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'
                ELSE 'TT'
            END
    END AS tenure_4_group,
    CASE
        WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN
            CASE
                WHEN DATEDIFF(last_day(deal_date), last_on_date) <= 90 THEN 'NT'
                ELSE 'TT'
            END
        ELSE
            CASE
                WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'
                ELSE 'TT'
            END
    END AS tenure_2_group_with_rt_data,
   --service agreement
	sa_version,
	CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END AS sa_type,
	concat(CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END,'-',tchr_level) as sa_rank,
   --type
	is_full_time_desc,
	CASE WHEN center_type_desc = 'TBT' THEN 'TBT' ELSE 'HBT' END AS desc_type,
	CASE
		WHEN center_type_desc = 'TBT' THEN 'TBT'
		WHEN center_type_desc = 'CBT' THEN 'CBT'
		ELSE 'HBT'
	END AS center_type_desc,
	center_id,
	CASE WHEN (is_global_cn = '1' or is_global_pool = '1') THEN 'Overseas' ELSE 'Domestic' END AS teacher_group,
	CASE WHEN is_global_cn = '1' THEN 'OS Tagged Overall'
	     WHEN is_global_pool = '1' THEN 'OS Pool Overall'
	     WHEN course LIKE '%thirty_eight_peso%' THEN 'P38 Overall'
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50 Overall'
	     ELSE NULL
	END AS teacher_group_type_4,
	CASE WHEN is_global_cn = '1' THEN 'OS'
	     WHEN is_global_pool = '1' THEN 'OS'
	     WHEN course LIKE '%thirty_eight_peso%' THEN 'P38'
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50'
	     ELSE NULL
	END AS teacher_group_type_3,
	CASE WHEN is_global_cn = '1' THEN CONCAT('OS Tagged-',tchr_level)
	     WHEN is_global_pool = '1' THEN CONCAT('OS Pool-',tchr_level)
	     WHEN course LIKE '%thirty_eight_peso%' THEN CONCAT('P38-',tchr_level)
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN CONCAT('P50-',tchr_level)
	     ELSE NULL
	END AS group_level,
   --address
	adr_island_desc,
	adr_region_desc,
	adr_province_desc,
	adr_city_desc,
   --project
	is_fte,
	case when based_type = "FTEX" then 1 else 0	end as is_ftex,
	case when based_type = "FTHBT" then 1 else 0 end as is_fthbt,
	is_sbt,
	is_mentor,
	is_mentee,
	mentor_id,
   --compliance
	is_cpl_tesol,
	is_cpl_edu,
	is_cpl_identity,
	is_cpl_nbi,
	CASE 
        WHEN status_on_date < '2024-09-01' THEN 'until August 2024'
        ELSE substring(status_on_date, 1, 7)
    END AS compliance_tenure,
	CASE 
        WHEN is_cpl_tesol = 1 AND is_cpl_edu = 1 AND is_cpl_identity = 1 AND is_cpl_nbi = 1 THEN 1 
        ELSE 0 
    END AS compliant_status,
   --school related
	ind_desc,
	course,
	`degree`,
	case when `degree` RLIKE 'School|Student|Undergraduate|Vocational|less' then 'UG' else 'Graduate' end as educ_level, --rlike Matches using regular expressions, allowing for more complex and flexible pattern definitions
 	case when `degree` RLIKE 'School|Student|Undergraduate|Vocational|less' then 0 else 1 end as grad_counter, --like Matches using simple patterns with wildcards %, cannot read | and syntax will be longer when using like
 	case when `degree` RLIKE 'School|Student|Undergraduate|Vocational|less' then 1 else 0 end as ug_counter,
   --tenure range
 	FLOOR(months_between(TRUNC(deal_date, 'MM'), TRUNC(last_on_date, 'MM'))) AS months_diff,
   --SA lesson rate
    CASE WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '40'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '42'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '44'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '47'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '48'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '49'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '50'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '50'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '52'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '54'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '56'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '58'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '60'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '62'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '8' THEN '64'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '9' THEN '66'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '10' THEN '68'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '11' THEN '71'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '12' THEN '73'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '13' THEN '75'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '14' THEN '80'
	     ELSE NULL
	END AS sa_lesson_rate_peak,
	CASE WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '38'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '40'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '42'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '45'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '46'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '47'
	     WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '48'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '48'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '50'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '52'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '54'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '55'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '57'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '59'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '8' THEN '61'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '9' THEN '63'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '10' THEN '65'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '11' THEN '67'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '12' THEN '69'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '13' THEN '71'
	     WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '14' THEN '76'
	     ELSE NULL
	END AS sa_lesson_rate_non_peak,
   --headcount
    CASE WHEN status = 'on' THEN 1 ELSE 0 END AS latest_onlist,
    CASE WHEN tchr_id IS NOT NULL THEN 1 ELSE 0 END AS overall_onlist,
    CASE WHEN (course LIKE '%good|%' OR is_fte = 1 OR based_type = 'FTEX' OR is_mentor = 1) THEN "Good"
	WHEN course LIKE '%problematic|%' THEN "Problematic"
	WHEN course LIKE '%upper_median|%' THEN "Upper Median"
	ELSE "Median" END AS sub_category
    FROM
        dm.dm_tchr_tot_uvc_d
    WHERE
        is_full_time IN (5, 6, 7, 11, 19, 20, 21, 22, 503)
        AND deal_date = date_sub(current_date(), 1)
        AND (status = 'on' OR (SUBSTRING(status_off_date, 1, 7) >= SUBSTRING(deal_date, 1, 7)))
        AND tchr_level > 0
        --AND is_global_cn = 0  
        --AND is_global_pool = 0
    GROUP BY
	deal_date,
	tchr_id,
	real_name,
	demo_level,
	tchr_level,
	CASE WHEN sex = 'men' then 'M' else 'F' end,
	is_prohibited,
	status,
	status_on_date,
	status_off_date,
	src_details,
	last_on_date,
	sa_version,
	CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END,
	is_full_time_desc,
	CASE WHEN center_type_desc = 'TBT' THEN 'TBT' ELSE 'HBT' END,
	center_type_desc,
	center_id,
	CASE WHEN (is_global_cn = '1' or is_global_pool = '1') THEN 'Overseas' ELSE 'Domestic' END,
	CASE WHEN is_global_cn = '1' THEN 'OS Tagged Overall'
	     WHEN is_global_pool = '1' THEN 'OS Pool Overall'
	     WHEN course LIKE '%thirty_eight_peso%' THEN 'P38 Overall'
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50 Overall'
	     ELSE NULL
	END,
	CASE WHEN is_global_cn = '1' THEN 'OS'
	     WHEN is_global_pool = '1' THEN 'OS'
	     WHEN course LIKE '%thirty_eight_peso%' THEN 'P38'
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50'
	     ELSE NULL
	END,
	CASE WHEN is_global_cn = '1' THEN CONCAT('OS Tagged-',tchr_level)
	     WHEN is_global_pool = '1' THEN CONCAT('OS Pool-',tchr_level)
	     WHEN course LIKE '%thirty_eight_peso%' THEN CONCAT('P38-',tchr_level)
	     WHEN course NOT LIKE '%thirty_eight_peso%' THEN CONCAT('P50-',tchr_level)
	     ELSE NULL
	END,
	adr_island_desc,
	adr_region_desc,
	adr_province_desc,
	adr_city_desc,
	is_fte,
	case when based_type = "FTEX" then 1 else 0	end,
	case when based_type = "FTHBT" then 1 else 0 end,
	is_sbt,
	is_mentor,
	is_mentee,
	mentor_id,
	is_cpl_tesol,
	is_cpl_edu,
	is_cpl_identity,
	is_cpl_nbi,
	ind_desc,
	course,
	`degree`,
	CASE WHEN (course LIKE '%good|%' OR is_fte = 1 OR based_type = 'FTEX' OR is_mentor = 1) THEN "Good"
	WHEN course LIKE '%problematic|%' THEN "Problematic"
	WHEN course LIKE '%upper_median|%' THEN "Upper Median"
	ELSE "Median" END
),
tchr_performance AS (
-- Second script
    SELECT
	tchr_id,
--Overall
	sum(open_num_d) AS all_day_opened,
	sum(tot_booked_num_1v1) AS all_day_booked,
	sum(tot_end_num) AS all_day_ended,
--Evening Peak (18:00-20:30 interval)
	sum(evening_peak_open_num_1v1) AS evening_peak_opened,
	sum(evening_peak_booked_num_1v1) AS evening_peak_booked,
	sum(evening_peak_end_num) AS evening_peak_ended,
--Peak (18:00-20:30 weekday, 09:00-20:30 weekdend interval)
	sum(new_peak_open_num_1v1) AS peak_opened,
	sum(new_peak_booked_num_1v1) AS peak_booked,
	sum(new_peak_end_num) AS peak_ended,
--POP (19:00-20:30 interval)
	sum(pop_open_num_1v1) AS pop_opened,
	sum(pop_booked_num_1v1) AS pop_booked,
	sum(pop_end_num) AS pop_ended,
--4hai
	sum(tchr_absent_num_d) AS t_absent,
	case when sum(tchr_absent_num_d) > 0 then 1	else 0 end as absent_hc,
	sum(late_num_d) AS late,
	sum(early_num_d) AS early,
--others
	--sum(no_num_d) AS no_count,
	--sum(yes_num_d) AS yes_count,
	sum(miss_num_d) AS missed_count,
	sum(stdt_absent_num_d) AS s_absent,
	sum(sub_num_d) AS subbed_count,
	sum(not_agree_sub_miss_d) AS agree_sub_miss,
	sum(tot_refund_num_d) AS refund,
--number of days opened
	sum(CASE WHEN open_num_d > 0 THEN 1 ELSE 0 END) AS all_day_day,
	sum(CASE WHEN evening_peak_open_num_1v1 > 0 THEN 1 ELSE 0 END) AS evening_peak_day,
	sum(CASE WHEN new_peak_open_num_1v1 > 0 THEN 1 ELSE 0 END) AS peak_day,
	sum(CASE WHEN pop_open_num_1v1 > 0 THEN 1 ELSE 0 END) AS pop_day,
--active headcount
	CASE
		WHEN SUM(CASE WHEN open_num_d > 0 THEN 1 ELSE 0 END) > 0 THEN 1
		ELSE 0
	END AS all_day_hc,
	CASE
		WHEN sum(CASE WHEN evening_peak_open_num_1v1 > 0 THEN 1 ELSE 0 END) > 0 THEN 1
		ELSE 0
	END AS evening_peak_hc,
	CASE
		WHEN sum(CASE WHEN new_peak_open_num_1v1 > 0 THEN 1 ELSE 0 END) > 0 THEN 1
		ELSE 0
	END AS peak_hc,
	CASE
		WHEN sum(CASE WHEN pop_open_num_1v1 > 0 THEN 1 ELSE 0 END) > 0 THEN 1
		ELSE 0
	END AS pop_hc
    FROM
        dm.dm_tchr_tot_uvc_d
    WHERE
        is_full_time IN (5, 6, 7, 11, 19, 20, 21, 22, 503)
        AND deal_date BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
    GROUP BY
        tchr_id
),
favorite AS (
-- Third script
    SELECT
        teacher_id AS tchr_id,
        COUNT(user_id) AS favorite
    FROM
        dw.dw_teacher_fact_teacher_favorite
    WHERE
        date(add_time) BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
    GROUP BY
        teacher_id
),
future AS (
-- Fourth script
SELECT
    teacher_id,
--future slots
    COUNT(time_slot) AS total_future_slots,
    SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37) THEN 1 ELSE NULL END) AS future_evening_peak_slots,
    SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37) AND DAYOFWEEK(`date`) BETWEEN 2 AND 6 THEN 1 ELSE NULL END) AS future_peak_weekdays_slots,
    SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37, 36, 35, 34, 33, 32, 31, 30, 29, 28, 27, 26, 25, 24, 23, 22, 21, 20, 19) AND DAYOFWEEK(`date`) IN (1, 7) THEN 1 ELSE NULL END) AS future_peak_weekends_slots,
    SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39) THEN 1 ELSE NULL END) AS future_pop_slots,
    SUM(CASE WHEN time_slot IN (12, 11, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1) THEN 1 ELSE NULL END) AS future_ln_slots,
--headcount
    CASE
		WHEN COUNT(time_slot) > 0 THEN 1
		ELSE 0
	END AS future_total_hc,
	CASE
		WHEN SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37) THEN 1 ELSE NULL END) > 0 THEN 1
		ELSE 0
	END AS future_evening_peak_hc,
	CASE
		WHEN SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37) AND DAYOFWEEK(`date`) BETWEEN 2 AND 6 THEN 1 ELSE NULL END) > 0 THEN 1
		ELSE 0
	END AS future_peak_weekdays_hc,
	CASE
		WHEN SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39, 38, 37, 36, 35, 34, 33, 32, 31, 30, 29, 28, 27, 26, 25, 24, 23, 22, 21, 20, 19) AND DAYOFWEEK(`date`) IN (1, 7) THEN 1 ELSE NULL END) > 0 THEN 1
		ELSE 0
	END AS future_peak_weekends_hc,
	CASE
		WHEN SUM(CASE WHEN time_slot IN (44, 43, 42, 41, 40, 39) THEN 1 ELSE NULL END) > 0 THEN 1
		ELSE 0
	END AS future_pop_hc,
	CASE
		WHEN SUM(CASE WHEN time_slot IN (12, 11, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1) THEN 1 ELSE NULL END) > 0 THEN 1
		ELSE 0
	END AS future_ln_hc,
--interval type
    SUM(CASE WHEN time_slot >= 1 AND time_slot < 13 THEN 1 else 0 end) as future_LN,
    SUM(CASE WHEN time_slot >= 13 AND time_slot < 27 THEN 1 else 0 end) as future_Morning,
    SUM(CASE WHEN time_slot >= 27 AND time_slot < 37 THEN 1 else 0 end) as future_Afternoon,
    SUM(CASE WHEN time_slot >= 37 AND time_slot < 45 THEN 1 else 0 end) as future_Peak,
    SUM(CASE WHEN time_slot >= 45 AND time_slot <= 48 THEN 1 else 0 end) as future_BM
FROM
    dw.dw_teacher_fact_teacher_class_schedule
WHERE
    DATE(`date`) BETWEEN current_date() AND date_add(current_date(), 30)
    AND status = 'on'
GROUP BY
    teacher_id
),
rl AS (
-- Fifth script
SELECT
    tchr_id,
    count(distinct stdt_id) as stdt_id_distinct,
    sum(lesson_count) as lesson_count,
    SUM(favor_tchr_sum) as favor_tchr_sum,
    SUM(ttp_lesson) AS ttp_lesson,
    SUM(CASE WHEN lesson_count > 4 THEN 1 ELSE NULL END) AS reg_stu,
    SUM(CASE WHEN lesson_count > 4 THEN lesson_count ELSE NULL END) AS reg_lesson,
    SUM(CASE WHEN lesson_count > 5 THEN 1 ELSE NULL END) AS my_stu,
    SUM(CASE WHEN lesson_count > 5 THEN lesson_count ELSE NULL END) AS my_stu_lesson,
    SUM(CASE WHEN me_lesson_count > 4 THEN 1 ELSE NULL END) AS me_reg_stu,
    SUM(CASE WHEN me_lesson_count > 4 THEN me_lesson_count ELSE NULL END) AS me_reg_lesson,
    SUM(CASE WHEN favor_tchr_sum > 0 THEN 1 ELSE NULL END) AS favor,
--percentage per teacher
    sum(case when lesson_count > 4 then lesson_count else 0 end) / nullif(sum(lesson_count),0) as rl_share_per_teacher,
	sum(case when favor_tchr_sum > 0 then 1 else 0 end) / nullif(count(distinct stdt_id),0) as fave_rate_per_teacher
FROM
    (SELECT
        tchr_id,
        stdt_id,
        COUNT(CASE WHEN apt_type = 'bind_tea' THEN apt_id ELSE NULL END) AS ttp_lesson,
        COUNT(apt_id) AS lesson_count,
        COUNT(CASE WHEN cur_country_name IN ('叙利亚', '以色列', '伊拉克', '卡塔尔', '叙利亚', '埃及', '巴林', '沙特阿拉伯', '科威特', '约旦', '阿曼', '阿联酋', '也门', '苏丹') THEN apt_id ELSE NULL END) AS me_lesson_count,
        SUM(is_favor_tchr) AS favor_tchr_sum
    FROM
        dm.dm_crs_rglr_prfm_dtl_d
    WHERE
        deal_date BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") and date_sub(current_date(), 1)
        AND status = 'end'
        AND point_type NOT IN ('pthpoint', 'word1v1')
        AND category = 'ph_buy'
    GROUP BY
        tchr_id,
        stdt_id) AS t1
GROUP BY
    tchr_id
),
earning AS (
-- Sixth script
select
        tchr_id,
--earning share
        sum(commission_amount) as co_share, --CO share
        sum(tchr_amount) as teacher_share, --Teacher share
        sum(pay_amount) as lesson_earnings, --Total earnings for lesson
--earning range
        case when sum(pay_amount) >= 500 then 1 else 0 end as greater_than_equal_500_earning,
        case when (sum(pay_amount) > 0 and sum(pay_amount) < 500) then 1 else 0 end as less_than_500_earning,
        case when (sum(pay_amount) is NULL or sum(pay_amount) = 0) then 1 else 0 end as no_earning,
        case when sum(pay_amount) < 0 then 1 else 0 end as negative_earning,
        case when sum(pay_amount) >= 10000 then 1 else 0 end as greater_than_equal_10000_earning,
        case when sum(pay_amount) >= 500 then sum(pay_amount) else NULL end as earning_final,
		CASE WHEN sum(pay_amount) < 0 THEN 'negative amount'
		     WHEN sum(pay_amount) is NULL or sum(pay_amount) = 0 THEN '0 amount'
		     WHEN sum(pay_amount) > 0 and sum(pay_amount) < 500 THEN 'less than 500'
		     WHEN sum(pay_amount) >= 500 and sum(pay_amount) <= 10000 THEN '500-10,000'
		     WHEN sum(pay_amount) > 10000 and sum(pay_amount) <= 12000 THEN '10,001-12,000'
		     WHEN sum(pay_amount) > 12000 and sum(pay_amount) <= 15000 THEN '12,001-15,000'
		     WHEN sum(pay_amount) > 15000 THEN 'greater then 15,000'
		     ELSE NULL
		END AS earning_range,
		CASE WHEN sum(pay_amount) < 0 THEN 'negative earning'
		     WHEN sum(pay_amount) is NULL or sum(pay_amount) = 0 THEN 'no earning'
		     WHEN sum(pay_amount) > 0 and sum(pay_amount) < 500 THEN 'less than 500'
		     WHEN sum(pay_amount) >= 500 and sum(pay_amount) < 5000 THEN '500-4,999'
		     WHEN sum(pay_amount) >= 5000 and sum(pay_amount) < 10000 THEN '5,000-9,999'
		     WHEN sum(pay_amount) >= 10000 and sum(pay_amount) < 15000 THEN '10,000-14,999'
		     WHEN sum(pay_amount) >= 15000 THEN '15,000 and more'
		     ELSE NULL
		END AS polaris_range
from
        dm.dm_tchr_salary_d
where
        deal_date between date_format(date_sub(current_date, 1), "YYYY-MM-01") and date_sub(current_date(), 1)
        and salary_type != "TranferSalary" 
        and currency_type = "PHP"
group by
        tchr_id
),
eval AS (
-- Seventh script
select
		tchr_id,
--bad eval
		sum(CASE
			WHEN yes_no = "n" THEN 1
			ELSE 0
		END) AS be_no,
--good eval
		sum(CASE
			WHEN yes_no = "y" THEN 1
			ELSE 0
		END) AS ge_yes
	FROM
		dm.dm_crs_rglr_prfm_dtl_d
	WHERE
		deal_date BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
		AND status IN ("t_absent", "s_absent", "end")
		AND category IN ("ph_buy")
		AND point_type NOT IN ('pthpoint', 'word1v1')
	GROUP BY
	    tchr_id
),
overseas_peak AS (
-- Ninth script
SELECT
    t1.teacher_id,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.category NOT IN ('ea_buy', 'nat_buy')
         AND t1.project_code NOT IN ('sbt_hbt','b2s')
         AND t1.time_slot IN (37,38,39,40,41,42,43,44)
         THEN t1.appoint_id 
    END) AS os_eve_peak_open_2200,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.category NOT IN ('ea_buy', 'nat_buy')
         AND t1.status_detail IN ('end', 't_absent', 's_absent')
         AND t1.category = "ph_buy"
         AND t1.time_slot IN (37,38,39,40,41,42,43,44)
         THEN t1.appoint_id 
    END) AS os_eve_peak_booked_2200,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.category NOT IN ('ea_buy', 'nat_buy')
         AND t1.status_detail IN ('t_absent')
         AND t1.category = "ph_buy"
         AND t1.time_slot IN (37,38,39,40,41,42,43,44)
         THEN t1.appoint_id 
    END) AS os_eve_peak_t_absent_2200
FROM
    dw.dw_teacher_fact_teacher_class_schedule t1
JOIN
    dm.dm_tchr_tot_uvc_d t2 ON t1.teacher_id = t2.tchr_id
WHERE
    t1.`date` BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") AND DATE_SUB(CURRENT_DATE(), 1)
    AND t2.is_full_time IN (5, 6, 7, 11, 19, 20, 21, 22, 503)
    AND t2.deal_date = DATE_SUB(CURRENT_DATE(), 1)
    AND (t2.is_global_cn = '1' OR t2.is_global_pool = '1')
    AND (t2.status = 'on' OR (SUBSTRING(t2.status_off_date, 1, 7) >= SUBSTRING(t2.deal_date, 1, 7)))
GROUP BY
    teacher_id
),
late_night AS (
-- Tenth script
SELECT
    t1.teacher_id,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.category NOT IN ('ea_buy', 'nat_buy')
         AND t1.project_code NOT IN ('sbt_hbt','b2s')
         AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
         THEN t1.appoint_id
    END) AS ln_open,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.status_detail IN ('end', 't_absent', 's_absent')
         AND t1.category = "ph_buy"
         AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
         THEN t1.appoint_id 
    END) AS ln_booked,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.status_detail IN ('end')
         AND t1.category = "ph_buy"
         AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
         THEN t1.appoint_id 
    END) AS ln_ended,
    COUNT(CASE 
        WHEN t1.status = 'on'
         AND t1.status_detail IN ('t_absent')
         AND t1.category = "ph_buy"
         AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
         THEN t1.appoint_id 
    END) AS ln_t_absent,
    CASE 
        WHEN COUNT(CASE 
            WHEN t1.status = 'on'
             AND t1.category NOT IN ('ea_buy', 'nat_buy')
             AND t1.project_code NOT IN ('sbt_hbt', 'b2s')
             AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
             THEN t1.appoint_id 
        END) > 0 THEN 1
        ELSE 0
    END AS ln_hc,
    COUNT(DISTINCT CASE
        WHEN t1.status = 'on'
            AND t1.category NOT IN ('ea_buy', 'nat_buy')
            AND t1.project_code NOT IN ('sbt_hbt', 'b2s')
            AND t1.time_slot IN (1,2,3,4,5,6,7,8,9,10,11,12)
        THEN t1.`date`
    END) AS ln_days
FROM
    dw.dw_teacher_fact_teacher_class_schedule t1
JOIN
    dm.dm_tchr_tot_uvc_d t2 ON t1.teacher_id = t2.tchr_id
WHERE
    t1.`date` BETWEEN date_format(date_sub(current_date, 1), "YYYY-MM-01") AND DATE_SUB(CURRENT_DATE(), 1)
    AND t2.is_full_time IN (5, 6, 7, 11, 19, 20, 21, 22, 503)
    AND t2.deal_date = DATE_SUB(CURRENT_DATE(), 1)
    AND (t2.status = 'on' OR (SUBSTRING(t2.status_off_date, 1, 7) >= SUBSTRING(t2.deal_date, 1, 7)))
GROUP BY
    teacher_id
),
auto_open AS ( -- 1 Mon 
-- Eleventh script
SELECT
    teacher_id,
    COUNT(slot_id) AS open_fixed_sched,
    SUM(CASE WHEN stu_id > 0 THEN 1 ELSE 0 END) AS booked_fixed_sched,
    SUM(CASE WHEN slot_id IN (1,2,3,4,5,6,7) THEN 1 ELSE 0 END) AS ln_open_fixed_sched,
    SUM(CASE WHEN stu_id > 0 AND slot_id IN (1,2,3,4,5,6,7,8,9,10,11,12) THEN 1 ELSE 0 END) AS ln_booked_fixed_sched,
    SUM(CASE WHEN slot_id IN (37,38,39,40,41,42,43,44) THEN 1 ELSE 0 END) AS eve_peak_open_fixed_sched,
    SUM(CASE WHEN stu_id > 0 AND slot_id IN (37,38,39,40,41,42,43,44) THEN 1 ELSE 0 END) AS eve_peak_booked_fixed_sched,
    SUM(CASE WHEN slot_id IN (45,46,47,48) THEN 1 ELSE 0 END) AS before_ln_open_fixed_sched,
    SUM(CASE WHEN stu_id > 0 AND slot_id IN (45,46,47,48) THEN 1 ELSE 0 END) AS before_ln_booked_fixed_sched,
    SUM(CASE
	    WHEN (slot_id IN (37,38,39,40,41,42,43,44) and week in (1,2,3,4,5))
          OR (slot_id >= 19 and slot_id <= 44 and week in (6,7))
          THEN 1 ELSE 0
    END) AS peak_open_fixed_sched,
    SUM(CASE
	    WHEN (stu_id > 0 AND slot_id IN (37,38,39,40,41,42,43,44) and week in (1,2,3,4,5))
	      OR (stu_id > 0 AND slot_id >= 19 and slot_id <= 44 and week in (6,7))
          THEN 1 ELSE 0
    END) AS peak_booked_fixed_sched
FROM
    ods_teanew.teacher_auto_openclass_plan
WHERE
    partition_id = DATE_SUB(CURRENT_DATE(), 1)
    AND plan_status = 1 -- (1=fixed student, 2=reg student)
GROUP BY
    teacher_id
),
lesson_dom AS (
	SELECT
		tchr_id,
        CASE WHEN (COUNT(apt_id)) > 0 THEN 1 ELSE 0 END AS domestic_hc,
		COUNT(apt_id) AS dom_booked,
		COUNT(CASE WHEN status = 'end' THEN apt_id END) AS dom_ended,
		COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 22 THEN apt_id END) AS dom_eve_peaked_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 22 AND status = 'end' THEN apt_id END) AS dom_eve_peaked_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 22 THEN apt_id END) AS dom_pop_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 22 AND status = 'end' THEN apt_id END) AS dom_pop_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 6 THEN apt_id END) AS dom_ln_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 6 AND status = 'end' THEN apt_id END) AS dom_ln_ended,
		SUM(is_t_absent) AS dom_t_absent,
		SUM(is_late) AS dom_late,
		SUM(is_early) AS dom_early,
		SUM(CASE WHEN yes_no = 'n' THEN 1 END) AS dom_be,
		SUM(CASE WHEN yes_no = 'y' THEN 1 END) AS dom_yes,
		SUM(is_miss) AS dom_missed,
		COUNT(CASE WHEN status = 's_absent' THEN apt_id END) AS dom_s_absent,
		SUM(is_sub) AS dom_subbed,
		SUM(not_agree_sub) AS dom_not_agree_sub
    FROM
        dm.dm_crs_rglr_prfm_dtl_d
    WHERE
        DATE(start_time) BETWEEN date_format(date_sub(current_date(), 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
        AND category in ('ph_buy')
        AND status IN ('t_absent', 'end', 's_absent')
        AND overseas_type <> 'overseas'
        AND point_type NOT IN ('pthpoint', 'word1v1')
    GROUP BY 
    	tchr_id
), lesson_os AS (
	SELECT
		tchr_id,
        CASE WHEN (COUNT(apt_id)) > 0 THEN 1 ELSE 0 END AS overseas_hc,
		COUNT(apt_id) AS os_booked,
		COUNT(CASE WHEN status = 'end' THEN apt_id END) AS os_ended,
		COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 21 THEN apt_id END) AS os_eve_peaked_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 21 AND status = 'end' THEN apt_id END) AS os_eve_peaked_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 21 THEN apt_id END) AS os_pop_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 21 AND status = 'end' THEN apt_id END) AS os_pop_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 3 THEN apt_id END) AS os_ln_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 3 AND status = 'end' THEN apt_id END) AS os_ln_ended,
		SUM(is_t_absent) AS os_t_absent,
		SUM(is_late) AS os_late,
		SUM(is_early) AS os_early,
		SUM(CASE WHEN yes_no = 'n' THEN 1 END) AS os_be,
		SUM(CASE WHEN yes_no = 'y' THEN 1 END) AS os_yes,
		SUM(is_miss) AS os_missed,
		COUNT(CASE WHEN status = 's_absent' THEN apt_id END) AS os_s_absent,
		SUM(is_sub) AS os_subbed,
		SUM(not_agree_sub) AS os_not_agree_sub
    FROM
        dm.dm_crs_rglr_prfm_dtl_d
    WHERE
        DATE(start_time) BETWEEN date_format(date_sub(current_date(), 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
        AND category in ('ph_buy')
        AND status IN ('t_absent', 'end', 's_absent')
        AND overseas_type = 'overseas'
        AND point_type NOT IN ('pthpoint', 'word1v1')
    GROUP BY 
    	tchr_id
),
lesson_me AS (
	SELECT
		tchr_id,
        CASE WHEN (COUNT(apt_id)) > 0 THEN 1 ELSE 0 END AS me_hc,
		COUNT(apt_id) AS me_booked,
		COUNT(CASE WHEN status = 'end' THEN apt_id END) AS me_ended,
		COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 22 THEN apt_id END) AS me_eve_peaked_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 18 AND HOUR(start_time) < 22 AND status = 'end' THEN apt_id END) AS me_eve_peaked_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 22 THEN apt_id END) AS me_pop_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 19 AND HOUR(start_time) < 22 AND status = 'end' THEN apt_id END) AS me_pop_ended,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 6 THEN apt_id END) AS me_ln_booked,
    	COUNT(CASE WHEN HOUR(start_time) >= 0 AND HOUR(start_time) < 6 AND status = 'end' THEN apt_id END) AS me_ln_ended,
		SUM(is_t_absent) AS me_t_absent,
		SUM(is_late) AS me_late,
		SUM(is_early) AS me_early,
		SUM(CASE WHEN yes_no = 'n' THEN 1 END) AS me_be,
		SUM(CASE WHEN yes_no = 'y' THEN 1 END) AS me_yes,
		SUM(is_miss) AS me_missed,
		COUNT(CASE WHEN status = 's_absent' THEN apt_id END) AS me_s_absent,
		SUM(is_sub) AS me_subbed,
		SUM(not_agree_sub) AS me_not_agree_sub
    FROM
        dm.dm_crs_rglr_prfm_dtl_d
    WHERE
        DATE(start_time) BETWEEN date_format(date_sub(current_date(), 1), "YYYY-MM-01") AND date_sub(current_date(), 1)
        AND category in ('ph_buy')
        AND status IN ('t_absent', 'end', 's_absent')
        AND point_type NOT IN ('pthpoint', 'word1v1')
        AND cur_country_name IN ('以色列', '伊拉克', '卡塔尔', '叙利亚', '埃及', '巴林', '沙特阿拉伯', '科威特', '约旦', '阿曼', '阿联酋', '也门', '苏丹')
    GROUP BY 
    	tchr_id
),
latest_scores AS (
    SELECT
        teacher_id,
        CASE 
            WHEN MAX(has_reason) > 0 THEN 0
            ELSE SUM(score)
        END AS score
    FROM (
        SELECT
            teacher_id,
            score_time,
            score,
            CASE 
                WHEN qa_reason NOT IN ('', '{"reason_labels":"","inputValue":""}') THEN 1 ELSE 0 
            END AS has_reason,
            MAX(score_time) OVER (PARTITION BY teacher_id) AS max_score_time
        FROM (
            SELECT 
                t1.teacher_id,
                t1.score_time,
                t2.qa_reason,
                t2.score
            FROM sjp_ods_talkplatform_qa_inspection.qa_inspection_result t1
            LEFT JOIN sjp_ods_talkplatform_qa_inspection.qa_inspection_result_detail t2
                ON t1.appoint_id = t2.appoint_id
            WHERE
                t2.qa_item_id IN (
                    SELECT id
                    FROM sjp_ods_talkplatform_qa_inspection.qa_standard
                    WHERE partition_id = DATE_SUB(CURRENT_DATE(), 1)
                      AND type = 9
                )
                AND t1.partition_id = DATE_SUB(CURRENT_DATE(), 1)
                AND t2.partition_id = DATE_SUB(CURRENT_DATE(), 1)
                AND DATE(t1.score_time) BETWEEN DATE_FORMAT(DATE_SUB(CURRENT_DATE(), 1), 'yyyy-MM-01') AND DATE_SUB(CURRENT_DATE(), 1)
            UNION ALL
            SELECT 
                t1.teacher_id,
                t1.score_time,
                t2.qa_reason,
                t2.score
            FROM ods_talkplatform_qa_inspection.qa_inspection_result t1
            LEFT JOIN ods_talkplatform_qa_inspection.qa_inspection_result_detail t2
                ON t1.appoint_id = t2.appoint_id
            WHERE
                t2.qa_item_id IN (
                    SELECT id
                    FROM ods_talkplatform_qa_inspection.qa_standard
                    WHERE partition_id = DATE_SUB(CURRENT_DATE(), 1)
                      AND type = 9
                )
                AND t1.partition_id = DATE_SUB(CURRENT_DATE(), 1)
                AND t2.partition_id = DATE_SUB(CURRENT_DATE(), 1)
                AND DATE(t1.score_time) BETWEEN DATE_FORMAT(DATE_SUB(CURRENT_DATE(), 1), 'yyyy-MM-01') AND DATE_SUB(CURRENT_DATE(), 1)
        ) qa_scores
    ) max_qa_scores
    WHERE score_time = max_score_time
    GROUP BY teacher_id
), actual_ttp AS
(SELECT
        teacher_id,
        COUNT(appoint_id) AS ttp_open_fixed
FROM ods_talkplatform_teacher.teacher_class_schedule
WHERE 
        `date` BETWEEN DATE_FORMAT(DATE_SUB(CURRENT_DATE(), 1), 'yyyy-MM-01') AND DATE_SUB(CURRENT_DATE(), 1)
        AND status = 'on'
        AND source = 2
        AND partition_id = date_sub(current_date(), 1)
GROUP BY teacher_id
), ave_open AS 
(SELECT 
	t.teacher_id, 
	SUM(CASE WHEN t.opened > 3 THEN 1 ELSE 0 END) AS aos
FROM
	(SELECT 
		teacher_id, 
		dayofweek(`date`) as day_of_week,
		time_slot,
		COUNT(time_slot) AS opened
	FROM ods_talkplatform_teacher.teacher_class_schedule
		WHERE 
        	`date` BETWEEN date_sub(CURRENT_DATE(), 7) AND date_add(CURRENT_DATE(), 20)
        	AND status = 'on'
        	AND source = 2 --ttp
        	AND partition_id = date_sub(current_date(), 1)
	GROUP BY teacher_id, 
		dayofweek(`date`),
		time_slot
	) t
GROUP BY t.teacher_id
)
SELECT
    i.perf_month,
    i.perf_quarter,
    i.tchr_id,
    i.real_name,
    i.demo_level,
    i.tchr_level,
    i.gender,
    i.is_prohibited,
    i.status,
    i.status_on_date,
    i.status_off_date,
    i.last_on_date,
    i.launch_cohort,
    i.src_details,
    i.attrition,
    i.attrition_cohort,
    i.launches_same_month,
    i.returning_same_month,
    i.rt_counter_overall,
    i.rt_cohort_overall,
    i.tenure_90_days,
    i.tenure_4_group,
    i.tenure_2_group_with_rt_data,
    i.sa_version,
    i.sa_type,
    i.sa_rank,
    i.is_full_time_desc,
    i.desc_type,
    i.center_type_desc,
    CASE WHEN i.desc_type IN ('TBT', 'CBT') THEN i.center_id ELSE 0 END AS center_id,
    i.teacher_group,
    i.teacher_group_type_4,
    i.teacher_group_type_3,
    i.group_level,
    i.adr_island_desc,
    i.adr_region_desc,
    i.adr_province_desc,
    i.adr_city_desc,
    i.is_fte,
    i.is_ftex,
    i.is_fthbt,
    i.is_sbt,
    i.is_mentor,
    i.is_mentee,
    i.mentor_id,
    i.is_cpl_tesol,
    i.is_cpl_edu,
    i.is_cpl_identity,
    i.is_cpl_nbi,
    i.compliance_tenure,
    i.compliant_status,
    i.ind_desc,
    i.course,
    i.degree,
    i.educ_level,
    i.grad_counter,
    i.ug_counter,
    CASE 
        WHEN i.months_diff BETWEEN 0 AND 3 THEN '0-3 months'
        WHEN i.months_diff BETWEEN 4 AND 6 THEN '4-6 months'
        WHEN i.months_diff BETWEEN 7 AND 12 THEN '7-12 months'
        WHEN i.months_diff BETWEEN 13 AND 24 THEN '13-24 months'
        WHEN i.months_diff > 24 THEN 'More than 24 months'
        ELSE 'Invalid' 
    END AS tenure_range_1,
    CASE 
        WHEN i.months_diff BETWEEN 0 AND 3 THEN '0-3 months'
        WHEN i.months_diff BETWEEN 4 AND 6 THEN '4-6 months'
        WHEN i.months_diff BETWEEN 7 AND 12 THEN '7-12 months'
        WHEN i.months_diff BETWEEN 13 AND 24 THEN '13-24 months'
        WHEN i.months_diff > 12 THEN '13 Above'
        ELSE 'Invalid' 
    END AS tenure_range_2,
    CASE 
        WHEN i.months_diff <= 1 THEN '1 month'
        WHEN i.months_diff = 2 THEN '2 months'
        WHEN i.months_diff = 3 THEN '3 months'
        WHEN i.months_diff = 4 THEN '4 months'
        WHEN i.months_diff = 5 THEN '5 months'
        WHEN i.months_diff = 6 THEN '6 months'
        WHEN i.months_diff = 7 THEN '7 months'
        WHEN i.months_diff = 8 THEN '8 months'
        WHEN i.months_diff = 9 THEN '9 months'
        WHEN i.months_diff = 10 THEN '10 months'
        WHEN i.months_diff = 11 THEN '11 months'
        WHEN i.months_diff = 12 THEN '12 months'
        WHEN i.months_diff BETWEEN 13 AND 18 THEN '13-18 months'
        WHEN i.months_diff BETWEEN 19 AND 24 THEN '19-24 months'
        WHEN i.months_diff BETWEEN 25 AND 36 THEN '25-36 months'
        WHEN i.months_diff BETWEEN 37 AND 48 THEN '37-48 months'
        WHEN i.months_diff BETWEEN 49 AND 60 THEN '49-60 months'
        WHEN i.months_diff > 60 THEN 'more than 60 months'
        ELSE 'Invalid' 
    END AS tenure_range_3,
    i.sa_lesson_rate_peak,
    i.sa_lesson_rate_non_peak,
    i.latest_onlist,
    i.overall_onlist,
    p.all_day_opened,
	p.all_day_booked,
	p.all_day_ended,
	CASE WHEN p.all_day_ended > 0 THEN 1 ELSE 0 END ended_hc,
    p.evening_peak_opened,
	p.evening_peak_booked,
	p.evening_peak_ended,
    p.peak_opened,
	p.peak_booked,
	p.peak_ended,
    p.pop_opened,
	p.pop_booked,
	p.pop_ended,
    p.t_absent,
    p.absent_hc,
    p.late,
	p.early,
    p.missed_count,
	p.s_absent,
	p.subbed_count,
	p.agree_sub_miss,
	p.refund,
    p.all_day_day,
	p.evening_peak_day,
	p.peak_day,
	p.pop_day,
	p.all_day_hc,
    p.evening_peak_hc,
    p.peak_hc,
    p.pop_hc,
    COALESCE(fa.favorite, 0) as favorite,
    COALESCE(fu.total_future_slots, 0) as total_future_slots,
    COALESCE(fu.future_evening_peak_slots, 0) as future_evening_peak_slots,
    COALESCE(fu.future_peak_weekdays_slots, 0) as future_peak_weekdays_slots,
    COALESCE(fu.future_peak_weekends_slots, 0) as future_peak_weekends_slots,
    COALESCE(fu.future_pop_slots, 0) as future_pop_slots,
    COALESCE(fu.future_ln_slots, 0) as future_ln_slots,
    COALESCE(fu.future_total_hc, 0) as future_total_hc,
	COALESCE(fu.future_evening_peak_hc, 0) as future_evening_peak_hc,
	COALESCE(fu.future_peak_weekdays_hc, 0) as future_peak_weekdays_hc,
	COALESCE(fu.future_peak_weekends_hc, 0) as future_peak_weekends_hc,
	COALESCE(fu.future_pop_hc, 0) as future_pop_hc,
	COALESCE(fu.future_ln_hc, 0) as future_ln_hc,
    COALESCE(fu.future_LN, 0) as future_LN,
    COALESCE(fu.future_Morning, 0) as future_Morning,
    COALESCE(fu.future_Afternoon, 0) as future_Afternoon,
    COALESCE(fu.future_Peak, 0) as future_Peak,
    COALESCE(fu.future_BM, 0) as future_BM,
    COALESCE(rl.stdt_id_distinct, 0) as stdt_id_distinct,
    COALESCE(rl.lesson_count, 0) as lesson_count,
    COALESCE(rl.favor_tchr_sum, 0) as favor_tchr_sum,
    COALESCE(rl.reg_stu, 0) as reg_stu,
    COALESCE(rl.reg_lesson, 0) as reg_lesson,
    COALESCE(rl.my_stu, 0) as my_stu,
    COALESCE(rl.my_stu_lesson, 0) as my_stu_lesson,
    COALESCE(rl.me_reg_stu, 0) as me_reg_stu,
    COALESCE(rl.me_reg_lesson, 0) as me_reg_lesson,
    COALESCE(rl.favor, 0) as favor,
    COALESCE(rl.rl_share_per_teacher, 0) as rl_share_per_teacher,
	COALESCE(rl.fave_rate_per_teacher, 0) as fave_rate_per_teacher,
	COALESCE(ea.co_share, 0) as co_share,
	COALESCE(ea.teacher_share, 0) as teacher_share,
	COALESCE(ea.lesson_earnings, 0) as lesson_earnings,
    COALESCE(ea.greater_than_equal_500_earning, 0) as greater_than_equal_500_earning,
    COALESCE(ea.less_than_500_earning, 0) as less_than_500_earning,
    COALESCE(ea.no_earning, 1) as no_earning,
    COALESCE(ea.negative_earning, 0) as negative_earning,
    COALESCE(ea.greater_than_equal_10000_earning, 0) as greater_than_equal_10000_earning,
    COALESCE(ea.earning_range, '0 amount') as earning_range,
    COALESCE(ea.polaris_range, 'no earning') as polaris_range,
    COALESCE(ev.be_no, 0) as be_no,
    COALESCE(ev.ge_yes, 0) as ge_yes,
	COALESCE(ospk.os_eve_peak_open_2200, 0) as os_eve_peak_open_2200,
	COALESCE(ospk.os_eve_peak_booked_2200, 0) as os_eve_peak_booked_2200,
	COALESCE(ospk.os_eve_peak_t_absent_2200, 0) as os_eve_peak_t_absent_2200,
	COALESCE(l.ln_open, 0) as ln_open,
	COALESCE(l.ln_booked, 0) as ln_booked,
	COALESCE(l.ln_ended, 0) as ln_ended,
	COALESCE(l.ln_t_absent, 0) as ln_t_absent,
	COALESCE(l.ln_hc, 0) as ln_hc,
	COALESCE(l.ln_days, 0) as ln_days,
    case when i.teacher_group = 'Domestic' and ao.open_fixed_sched > 0 then 'TTP DOM Teacher'
         when i.teacher_group = 'Overseas' and ao.open_fixed_sched > 0 then 'TTP OS Teacher'
         else 'Non TTP Teacher'
    end as is_ttp_teacher,     
    case when i.teacher_group = 'Domestic' and ao.open_fixed_sched > 0 then 1 else 0 end as ttp_dom_hc,
    case when i.teacher_group = 'Overseas' and ao.open_fixed_sched > 0 then 1 else 0 end as ttp_os_hc,    
	COALESCE(ao.open_fixed_sched, 0) as open_fixed_sched,
	case when ao.open_fixed_sched > 0 then 1 else 0 end as open_fixed_sched_hc,
	case when (ao.open_fixed_sched > 0 AND p.all_day_ended > 0)then 1 else 0 end as ttp_with_ended,
    COALESCE(ao.booked_fixed_sched, 0) as booked_fixed_sched,
    COALESCE(ao.ln_open_fixed_sched, 0) as ln_open_fixed_sched,
    COALESCE(ao.ln_booked_fixed_sched, 0) as ln_booked_fixed_sched,
    COALESCE(ao.eve_peak_open_fixed_sched, 0) as eve_peak_open_fixed_sched,
    COALESCE(ao.eve_peak_booked_fixed_sched, 0) as eve_peak_booked_fixed_sched,
    COALESCE(ao.before_ln_open_fixed_sched, 0) as before_ln_open_fixed_sched,
    COALESCE(ao.before_ln_booked_fixed_sched, 0) as before_ln_booked_fixed_sched,
    COALESCE(ao.peak_open_fixed_sched, 0) as peak_open_fixed_sched,
    COALESCE(ao.peak_booked_fixed_sched, 0) as peak_booked_fixed_sched,
    COALESCE(at.ttp_open_fixed, 0) AS ttp_open_fixed,
    COALESCE(av.aos, 0) AS aos,
    COALESCE(rl.ttp_lesson, 0) AS ttp_ended_lesson,
    earning_final,
    case when ea.greater_than_equal_500_earning = 1 then p.all_day_opened else NULL end as open_final,
    case when ea.greater_than_equal_500_earning = 1 then p.all_day_booked else NULL end as booked_final,
    case when ea.greater_than_equal_500_earning = 1 then p.all_day_ended else NULL end as ended_final,
    case when ea.greater_than_equal_500_earning = 1 then p.all_day_opened/p.all_day_day else NULL end as aos_final,
    case when ea.greater_than_equal_500_earning = 1 then p.all_day_day else NULL end as active_day_final,
    case when (p.all_day_hc = 1 AND i.status = 'on') then i.is_cpl_tesol else 0 end as active_tesol,
    case when (p.all_day_hc = 1 AND i.status = 'on') then i.is_cpl_edu else 0 end as active_edu,
    case when (p.all_day_hc = 1 AND i.status = 'on') then i.is_cpl_identity else 0 end as active_id,
    case when (p.all_day_hc = 1 AND i.status = 'on') then i.is_cpl_nbi else 0 end as active_nbi,
    case 
        when p.all_day_hc = 1 and 
             i.is_cpl_tesol = 1 and 
             i.is_cpl_edu = 1 and 
             i.is_cpl_identity = 1 and 
             i.is_cpl_nbi = 1 and 
             i.status = 'on'
        then 1 
        else 0 
    end as active_compliant,
    COALESCE((CASE WHEN ea.lesson_earnings > 0 THEN 1 ELSE 0 END), 0) as hc_with_earning_0,
    COALESCE((CASE WHEN ea.lesson_earnings >= 500 THEN 1 ELSE 0 END), 0) as hc_with_earning_500,
    COALESCE(ldom.domestic_hc, 0) AS domestic_hc,
  	COALESCE(ldom.dom_booked, 0) AS dom_booked,
  	COALESCE(ldom.dom_ended, 0) AS dom_ended,
  	COALESCE(ldom.dom_eve_peaked_booked, 0) AS dom_eve_peaked_booked,
  	COALESCE(ldom.dom_eve_peaked_ended, 0) AS dom_eve_peaked_ended,
  	COALESCE(ldom.dom_pop_booked, 0) AS dom_pop_booked,
  	COALESCE(ldom.dom_pop_ended, 0) AS dom_pop_ended,
  	COALESCE(ldom.dom_ln_booked, 0) AS dom_ln_booked,
  	COALESCE(ldom.dom_ln_ended, 0) AS dom_ln_ended,
  	COALESCE(ldom.dom_t_absent, 0) AS dom_t_absent,
  	COALESCE(ldom.dom_late, 0) AS dom_late,
  	COALESCE(ldom.dom_early, 0) AS dom_early,
  	COALESCE(ldom.dom_be, 0) AS dom_be,
  	COALESCE(ldom.dom_yes, 0) AS dom_yes,
  	COALESCE(ldom.dom_missed, 0) AS dom_missed,
  	COALESCE(ldom.dom_s_absent, 0) AS dom_s_absent,
  	COALESCE(ldom.dom_subbed, 0) AS dom_subbed,
  	COALESCE(ldom.dom_not_agree_sub, 0) AS dom_not_agree_sub,
  	COALESCE(los.overseas_hc, 0) AS overseas_hc,
  	COALESCE(los.os_booked, 0) AS os_booked,
  	COALESCE(los.os_ended, 0) AS os_ended,
  	COALESCE(los.os_eve_peaked_booked, 0) AS os_eve_peaked_booked,
  	COALESCE(los.os_eve_peaked_ended, 0) AS os_eve_peaked_ended,
  	COALESCE(los.os_pop_booked, 0) AS os_pop_booked,
  	COALESCE(los.os_pop_ended, 0) AS os_pop_ended,
  	COALESCE(los.os_ln_booked, 0) AS os_ln_booked,
  	COALESCE(los.os_ln_ended, 0) AS os_ln_ended,
  	COALESCE(los.os_t_absent, 0) AS os_t_absent,
  	COALESCE(los.os_late, 0) AS os_late,
  	COALESCE(los.os_early, 0) AS os_early,
  	COALESCE(los.os_be, 0) AS os_be,
  	COALESCE(los.os_yes, 0) AS os_yes,
  	COALESCE(los.os_missed, 0) AS os_missed,
  	COALESCE(los.os_s_absent, 0) AS os_s_absent,
  	COALESCE(los.os_subbed, 0) AS os_subbed,
  	COALESCE(los.os_not_agree_sub, 0) AS os_not_agree_sub,
  	COALESCE(lme.me_hc, 0) AS me_hc,
  	COALESCE(lme.me_booked, 0) AS me_booked,
  	COALESCE(lme.me_ended, 0) AS me_ended,
  	COALESCE(lme.me_eve_peaked_booked, 0) AS me_eve_peaked_booked,
  	COALESCE(lme.me_eve_peaked_ended, 0) AS me_eve_peaked_ended,
  	COALESCE(lme.me_pop_booked, 0) AS me_pop_booked,
  	COALESCE(lme.me_pop_ended, 0) AS me_pop_ended,
  	COALESCE(lme.me_ln_booked, 0) AS me_ln_booked,
  	COALESCE(lme.me_ln_ended, 0) AS me_ln_ended,
  	COALESCE(lme.me_t_absent, 0) AS me_t_absent,
  	COALESCE(lme.me_late, 0) AS me_late,
  	COALESCE(lme.me_early, 0) AS me_early,
  	COALESCE(lme.me_be, 0) AS me_be,
  	COALESCE(lme.me_yes, 0) AS me_yes,
  	COALESCE(lme.me_missed, 0) AS me_missed,
  	COALESCE(lme.me_s_absent, 0) AS me_s_absent,
  	COALESCE(lme.me_subbed, 0) AS me_subbed,
  	COALESCE(lme.me_not_agree_sub, 0) AS me_not_agree_sub,
  	hble.score,
  	CASE WHEN (hble.score IS NULL OR hble.score >= 80) THEN 1 ELSE NULL END AS qa_score_passed_failed,
  	CASE WHEN hble.score >= 80 THEN 1 ELSE NULL END AS actual_qa_passed,
  	CASE WHEN hble.score IS NOT NULL THEN 1 ELSE NULL END AS qa_coverage,
  	CASE 
		WHEN hble.score >= 90 THEN '90 and up'
		WHEN hble.score >= 80 THEN '80-89'
  		WHEN hble.score >= 70 THEN '70-79'
  		WHEN hble.score >= 60 THEN '60-69'
  		WHEN hble.score < 60 THEN 'Below 60'
  		ELSE NULL
  	END AS qa_score_range,
    i.sub_category
FROM
    tchr_info i
LEFT JOIN tchr_performance p ON i.tchr_id = p.tchr_id
LEFT JOIN favorite fa ON i.tchr_id = fa.tchr_id
LEFT JOIN future fu ON i.tchr_id = fu.teacher_id
LEFT JOIN rl rl ON i.tchr_id = rl.tchr_id
LEFT JOIN earning ea ON i.tchr_id = ea.tchr_id
LEFT JOIN eval ev ON i.tchr_id = ev.tchr_id
LEFT JOIN overseas_peak ospk ON i.tchr_id = ospk.teacher_id
LEFT JOIN late_night l ON i.tchr_id = l.teacher_id
LEFT JOIN auto_open ao ON i.tchr_id = ao.teacher_id
LEFT JOIN lesson_dom ldom ON i.tchr_id = ldom.tchr_id
LEFT JOIN lesson_os los ON i.tchr_id = los.tchr_id
LEFT JOIN lesson_me lme ON i.tchr_id = lme.tchr_id
LEFT JOIN latest_scores hble ON i.tchr_id = hble.teacher_id
LEFT JOIN actual_ttp at ON i.tchr_id = at.teacher_id
LEFT JOIN ave_open av ON i.tchr_id = av.teacher_id;
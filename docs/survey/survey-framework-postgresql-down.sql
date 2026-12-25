-- SmartKampus generic survey framework - destructive rollback DDL
-- WARNING: removes all survey definitions, participants, responses, answers, and results.
-- It does not remove source questions from public.lms_question.

BEGIN;

DROP TABLE IF EXISTS survey_measurement_result;
DROP TABLE IF EXISTS survey_measurement_run;
DROP TABLE IF EXISTS survey_response_score;
DROP TABLE IF EXISTS survey_answer_option;
DROP TABLE IF EXISTS survey_answer;
DROP TABLE IF EXISTS survey_response;
DROP TABLE IF EXISTS survey_campaign_target;
DROP TABLE IF EXISTS survey_participant;
DROP TABLE IF EXISTS survey_campaign_audience;
DROP TABLE IF EXISTS survey_campaign;
DROP TABLE IF EXISTS survey_version_question_option;
DROP TABLE IF EXISTS survey_version_question;
DROP TABLE IF EXISTS survey_dimension;
DROP TABLE IF EXISTS survey_instrument_version;
DROP TABLE IF EXISTS survey_instrument;
DROP TABLE IF EXISTS lms_question_category_item;
DROP TABLE IF EXISTS lms_question_category;

COMMIT;

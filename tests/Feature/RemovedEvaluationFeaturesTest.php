<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemovedEvaluationFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_feature_tables_are_not_present(): void
    {
        $this->assertFalse(Schema::hasTable('inkubis_formal_evaluations'));
        $this->assertFalse(Schema::hasTable('inkubis_formal_evaluation_evidences'));
        $this->assertFalse(Schema::hasTable('inkubis_progress_indicators'));
        $this->assertFalse(Schema::hasTable('inkubis_progress_reports'));
        $this->assertFalse(Schema::hasTable('inkubis_progress_values'));
        $this->assertFalse(Schema::hasTable('inkubis_progress_evidences'));
    }

    public function test_formal_evaluation_endpoints_are_removed(): void
    {
        $this->get('/evaluasi-formal')->assertNotFound();
        $this->post('/evaluasi-formal')->assertNotFound();
        $this->get('/evaluasi-formal/1')->assertNotFound();
        $this->put('/evaluasi-formal/1')->assertNotFound();
        $this->patch('/evaluasi-formal/1/review')->assertNotFound();

        $this->get('/tenant-evaluations')->assertNotFound();
        $this->get('/tenant-evaluations/1')->assertNotFound();
        $this->put('/tenant-evaluations/1')->assertNotFound();
        $this->post('/tenant-evaluations/1/submit')->assertNotFound();

        $this->post('/formal-evaluations/1/evidences')->assertNotFound();
        $this->get('/formal-evaluation-evidences/1/file')->assertNotFound();
        $this->delete('/formal-evaluation-evidences/1')->assertNotFound();
    }

    public function test_monthly_monitoring_and_progress_reporting_endpoints_remain_removed(): void
    {
        $this->get('/monitoring-tenant')->assertNotFound();
        $this->post('/monitoring-tenant/1/indicators')->assertNotFound();
        $this->patch('/monitoring-tenant/1/indicators/1')->assertNotFound();
        $this->delete('/monitoring-tenant/1/indicators/1')->assertNotFound();

        $this->get('/tenant-reports')->assertNotFound();
        $this->post('/tenant-reports')->assertNotFound();
        $this->post('/tenant-reports/1/submit')->assertNotFound();
        $this->post('/tenant-reports/1/evidences')->assertNotFound();
        $this->get('/tenant-report-evidences/1/file')->assertNotFound();
        $this->delete('/tenant-report-evidences/1')->assertNotFound();
        $this->patch('/program/1/tenant/1/progress-reports/1/validate')->assertNotFound();
    }
}

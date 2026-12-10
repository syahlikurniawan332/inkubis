<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProgressReportingDisabledTest extends TestCase
{
    public function test_monitoring_and_progress_reporting_endpoints_are_removed(): void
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

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 8.5pt; color: #000; }
  .page { padding: 15mm 12mm; }
  .header { text-align: center; margin-bottom: 12px; }
  .header h1 { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
  .header h2 { font-size: 10pt; font-weight: bold; }
  .header p { font-size: 8pt; color: #555; }
  .vacancy-info { margin-bottom: 10px; }
  .vacancy-info td { border: none; padding: 1px 4px; font-size: 8pt; }
  .vacancy-info .lbl { font-weight: bold; width: 110px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
  td, th { border: 1px solid #000; padding: 3px 4px; vertical-align: middle; text-align: center; font-size: 7.5pt; }
  th { background: #2a338f; color: #fff; font-weight: bold; }
  .left { text-align: left; }
  .section-title { background: #2a338f; color: #fff; font-weight: bold; font-size: 8pt; padding: 3px 6px; text-align: left; }
  .signature-area { margin-top: 30px; }
  .sig-line { display: inline-block; width: 45%; margin: 0 2%; text-align: center; }
  .sig-line .line { border-top: 1px solid #000; margin-top: 40px; padding-top: 4px; font-size: 7.5pt; font-weight: bold; }
  .sig-line .title { font-size: 7pt; color: #555; }
  .footer { margin-top: 15px; font-size: 7pt; color: #555; text-align: center; }
  .page-break { page-break-before: always; }
  .badge-qualified { color: #fff; background: #15803d; padding: 1px 4px; border-radius: 2px; font-size: 6.5pt; font-weight: bold; }
  .badge-disqualified { color: #fff; background: #b91c1c; padding: 1px 4px; border-radius: 2px; font-size: 6.5pt; font-weight: bold; }
  .eopt-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin: 0 1px; }
  .score-bar { height: 4px; border-radius: 2px; background: #e5e7eb; overflow: hidden; }
  .score-bar-fill { height: 100%; border-radius: 2px; }
  .mini-heatmap { display: flex; gap: 1px; }
  .mini-heatmap .cell { width: 8px; height: 8px; border-radius: 1px; }
  .chart-container { width: 100%; height: 60px; }
  .legend { font-size: 6pt; display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; margin-top: 4px; }
  .legend-item { display: flex; align-items: center; gap: 2px; }
  .legend-color { width: 10px; height: 6px; border-radius: 1px; }
</style>
</head>
<body>
<div class="page">
  <div class="header">
    <h1>Republic of the Philippines</h1>
    <h2>Civil Service Commission</h2>
    <h2>Regional Office No. VIII</h2>
    <h1>COMPARATIVE ASSESSMENT RESULT</h1>
    <p>For Endorsement to the Appointing Authority</p>
  </div>

  <table class="vacancy-info">
    <tr><td class="lbl">Position Title:</td><td>{{ $vacancy->position_title ?? '—' }}</td></tr>
    <tr><td class="lbl">Plantilla Item No.:</td><td>{{ $vacancy->plantilla_no ?? '—' }}</td></tr>
    <tr><td class="lbl">Salary Grade:</td><td>{{ $vacancy->salary_grade ?? '—' }}</td></tr>
    <tr><td class="lbl">Place of Assignment:</td><td>{{ $vacancy->place_of_assignment ?? '—' }}</td></tr>
    <tr><td class="lbl">Position Level:</td><td>{{ $vacancy->position_level ?? '—' }}</td></tr>
  </table>

  <!-- Score Distribution Charts -->
  <div class="section-title">SCORE DISTRIBUTION SUMMARY</div>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 6px; margin-bottom: 8px;">
    @foreach(['TWE' => $tweStats, 'CBWE' => $cbweStats, 'BEI' => $beiStats, 'EOPT' => $eoptStats] as $label => $stats)
      <div style="border: 1px solid #ddd; border-radius: 3px; padding: 4px; text-align: center;">
        <div style="font-size: 7pt; font-weight: bold; color: #2a338f;">{{ $label }}</div>
        <div class="score-bar" style="margin: 3px auto; width: 80%;">
          <div class="score-bar-fill" style="width: {{ $stats['pass_rate'] ?? 0 }}%; background: #15803d;"></div>
        </div>
        <div style="font-size: 6.5pt; color: #555;">
          {{ $stats['passed'] ?? 0 }}/{{ $stats['total'] ?? 0 }} passed ({{ $stats['pass_rate'] ?? 0 }}%)
        </div>
        <div class="legend" style="margin-top: 3px;">
          <span class="legend-item"><span class="legend-color" style="background: #15803d;"></span>Passed</span>
          <span class="legend-item"><span class="legend-color" style="background: #dc2626;"></span>Failed</span>
          <span class="legend-item"><span class="legend-color" style="background: #f59e0b;"></span>Pending</span>
        </div>
      </div>
    @endforeach
  </div>

  <!-- Main Comparative Table -->
  <table>
    <thead>
      <tr>
        <th width="24">#</th>
        <th width="100" class="left">Applicant</th>
        <th width="26">QS</th>
        <th width="28">TWE</th>
        <th width="28">CBWE</th>
        <th width="26">BEI</th>
        <th width="26">BI</th>
        <th width="80">EOPT</th>
        <th width="58" class="left">Deliberation Action</th>
        <th width="20">Rk</th>
        <th class="left">Remarks</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($applications as $i => $app)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td class="left">{{ $app->display_name }}</td>
        <td>
          @if ($app->qs_result === 'qualified')
            <span class="badge-qualified">Q</span>
          @elseif ($app->qs_result === 'disqualified')
            <span class="badge-disqualified">DQ</span>
          @else
            —
          @endif
        </td>
        <td>{{ optional($app->examScores->firstWhere('exam_type', 'TWE'))->percentage ?? '—' }}</td>
        <td>{{ $app->cbwe_avg ?? '—' }}</td>
        <td>{{ $app->bei_average ?? '—' }}</td>
        <td>
          @php $biReport = $app->backgroundInvestigationReports->first(); @endphp
          {{ $biReport && $biReport->submitted_at ? '✓' : '—' }}
        </td>
        <td style="font-size: 6.5pt;">
          @if ($app->eoptResults->isNotEmpty())
            @php $ratings = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']; @endphp
            @foreach ($ratings as $cat)
              @php $r = $app->eoptResults->first()->{$cat} ?? null; @endphp
              @if ($r)
                <span class="eopt-dot" style="background:
                  {{ match($r) { 'very_high' => '#059669', 'high' => '#16a34a', 'average' => '#f59e0b', 'low' => '#ea580c', 'very_low' => '#dc2626', default => '#d1d5db' } }}"></span>
              @else
                <span class="eopt-dot" style="background: #d1d5db;"></span>
              @endif
            @endforeach
          @else
            —
          @endif
        </td>
        <td class="left">{{ ucfirst(str_replace('_', ' ', $app->deliberationResult?->action ?? '—')) }}</td>
        <td>{{ optional($app->deliberationResult)->rank ?? '—' }}</td>
        <td class="left">{{ optional($app->deliberationResult)->remarks ?? '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="11" style="text-align: center; color: #999;">No applicants.</td></tr>
      @endforelse
    </tbody>
  </table>

  <!-- Heatmap Mini-Chart -->
  @if (count($applications) > 1)
  <div class="section-title" style="margin-top: 10px;">SCORE HEATMAP (NORMALIZED 0-100)</div>
  <div style="overflow-x: auto; margin-bottom: 8px;">
    <table style="border-collapse: collapse; font-size: 6.5pt;">
      <thead>
        <tr>
          <th style="border: 1px solid #000; padding: 2px 4px; width: 60px; text-align: left;">Applicant</th>
          @foreach(['QS', 'TWE', 'CBWE', 'BEI', 'EOPT', 'BI', 'Delib'] as $col)
            <th style="border: 1px solid #000; padding: 2px 4px; writing-mode: vertical-rl; text-orientation: mixed; width: 24px;">{{ $col }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @foreach ($applications as $i => $app)
        <tr>
          <td style="border: 1px solid #000; padding: 2px 4px; text-align: left; font-weight: bold;">{{ $app->display_name }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->qs_norm) }};">{{ $app->qs_result === 'qualified' ? 100 : ($app->qs_result === 'disqualified' ? 0 : '—') }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->twe_norm) }};">{{ $app->twe_norm ?? '—' }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->cbwe_norm) }};">{{ $app->cbwe_norm ?? '—' }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->bei_norm) }};">{{ $app->bei_norm ?? '—' }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->eopt_norm) }};">{{ $app->eopt_norm ?? '—' }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ $app->backgroundInvestigationReports->first()?->submitted_at ? '#15803d' : '#dc2626' }}; color: #fff;">{{ $app->backgroundInvestigationReports->first()?->submitted_at ? '✓' : '—' }}</td>
          <td style="border: 1px solid #000; padding: 2px; text-align: center; background: {{ \App\Http\Controllers\ComparativeAssessmentController::heatmapColor($app->delib_norm) }};">{{ $app->delib_norm ?? '—' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif

  <!-- Individual Score Breakdowns -->
  <div class="section-title" style="margin-top: 10px;">INDIVIDUAL SCORE BREAKDOWNS</div>
  @foreach ($applications as $app)
    <div style="border: 1px solid #ddd; border-radius: 3px; padding: 6px; margin-bottom: 6px; page-break-inside: avoid;">
      <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
        <span style="font-weight: bold; font-size: 8pt;">{{ $app->display_name }}</span>
        <span style="font-size: 7pt; color: #555;">Rank: {{ optional($app->deliberationResult)->rank ?? '—' }} | Action: {{ ucfirst(str_replace('_', ' ', $app->deliberationResult?->action ?? '—')) }}</span>
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 7pt;">
        <tr>
          <th style="border: 1px solid #ddd; padding: 2px; background: #f3f4f6; font-weight: bold; color: #000;">Stage</th>
          <th style="border: 1px solid #ddd; padding: 2px; background: #f3f4f6; font-weight: bold; color: #000;">Score</th>
          <th style="border: 1px solid #ddd; padding: 2px; background: #f3f4f6; font-weight: bold; color: #000;">Details</th>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">QS</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ $app->qs_result === 'qualified' ? 'Qualified' : ($app->qs_result === 'disqualified' ? 'Disqualified' : '—') }}</td>
          <td style="border: 1px solid #ddd; padding: 2px; font-size: 6.5pt;">
            Ed: {{ $app->qs_eval_detail['education'] ?? '—' }} | 
            Ex: {{ $app->qs_eval_detail['experience'] ?? '—' }} | 
            Tr: {{ $app->qs_eval_detail['training'] ?? '—' }} | 
            El: {{ $app->qs_eval_detail['eligibility'] ?? '—' }}
          </td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">TWE</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ optional($app->examScores->firstWhere('exam_type', 'TWE'))->percentage ?? '—' }}%</td>
          <td style="border: 1px solid #ddd; padding: 2px;">{{ optional($app->examScores->firstWhere('exam_type', 'TWE'))->raw_score ?? '—' }} / {{ optional($app->examScores->firstWhere('exam_type', 'TWE'))->max_score ?? '—' }}</td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">CBWE</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ $app->cbwe_avg ?? '—' }}</td>
          <td style="border: 1px solid #ddd; padding: 2px; font-size: 6.5pt;">
            @if ($app->cbwe_detail)
              @foreach ($app->cbwe_detail as $comp => $score)
                {{ ucfirst(str_replace('_', ' ', $comp)) }}: {{ $score }} | 
              @endforeach
            @endif
          </td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">BEI</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ $app->bei_avg ?? '—' }}</td>
          <td style="border: 1px solid #ddd; padding: 2px; font-size: 6.5pt;">
            @if ($app->bei_detail)
              @foreach ($app->bei_detail as $comp => $score)
                {{ ucfirst(str_replace('_', ' ', $comp)) }}: {{ $score }} | 
              @endforeach
            @endif
          </td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">EOPT</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">
            @if ($app->eoptResults->isNotEmpty())
              @php $ratings = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']; @endphp
              @foreach ($ratings as $cat)
                @php $r = $app->eoptResults->first()->{$cat} ?? null; @endphp
                @if ($r)
                  <span class="eopt-dot" style="background:
                    {{ match($r) { 'very_high' => '#059669', 'high' => '#16a34a', 'average' => '#f59e0b', 'low' => '#ea580c', 'very_low' => '#dc2626', default => '#d1d5db' } }}"></span>
                @else
                  <span class="eopt-dot" style="background: #d1d5db;"></span>
                @endif
              @endforeach
            @else
              —
            @endif
          </td>
          <td style="border: 1px solid #ddd; padding: 2px; font-size: 6.5pt;">
            @if ($app->eoptResults->isNotEmpty())
              @php $ratings = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']; @endphp
              @foreach ($ratings as $cat)
                @php $r = $app->eoptResults->first()->{$cat} ?? null; @endphp
                {{ ucfirst(str_replace('_', ' ', $cat)) }}: {{ $r }} |
              @endforeach
            @endif
          </td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">Background</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ $app->backgroundInvestigationReports->first()?->submitted_at ? 'Submitted' : 'Pending' }}</td>
          <td style="border: 1px solid #ddd; padding: 2px;">{{ $app->backgroundInvestigationReports->first()?->investigator_name ?? '—' }}</td>
        </tr>
        <tr>
          <td style="border: 1px solid #ddd; padding: 2px;">Deliberation</td>
          <td style="border: 1px solid #ddd; padding: 2px; text-align: center;">{{ ucfirst(str_replace('_', ' ', $app->deliberationResult?->action ?? '—')) }}</td>
          <td style="border: 1px solid #ddd; padding: 2px;">Rank: {{ optional($app->deliberationResult)->rank ?? '—' }} | {{ optional($app->deliberationResult)->remarks ?? '—' }}</td>
        </tr>
      </table>
    </div>
  @endforeach

  <div class="signature-area">
    <div class="sig-line">
      <div class="line">Chairperson, HRMPSB</div>
      <div class="title">Director III</div>
    </div>
    <div class="sig-line">
      <div class="line">Member, HRMPSB</div>
      <div class="title">&nbsp;</div>
    </div>
  </div>
  <div style="margin-top: 10px; text-align: center;">
    <div class="sig-line">
      <div class="line">Member, HRMPSB</div>
      <div class="title">&nbsp;</div>
    </div>
    <div class="sig-line">
      <div class="line">HRMPSB Secretariat</div>
      <div class="title">&nbsp;</div>
    </div>
  </div>

  <div class="footer">
    Generated by CSC RO VIII - Recruitment Portal &bull; {{ $generatedAt->format('F d, Y h:i A') }}
  </div>
</div>
</body>
</html>
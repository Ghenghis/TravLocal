<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../_helpers/HttpClient.php';
final class AuthFlowTest extends TestCase {
  private string $base; private HttpClient $http;
  protected function setUp(): void { $this->base=getenv('BASE_URL')?:'http://localhost:8080'; $this->http=new HttpClient(); }
  public function test_registration_page_reachable(): void {
    [$c,$b]=$this->http->get($this->base.'/anmelden.php');
    $this->assertTrue(in_array($c,[200,302]));
  }
}
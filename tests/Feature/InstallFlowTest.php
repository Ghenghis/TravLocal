<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../_helpers/HttpClient.php';
final class InstallFlowTest extends TestCase {
  private string $base; private HttpClient $http;
  protected function setUp(): void { $this->base=getenv('BASE_URL')?:'http://localhost:8080'; $this->http=new HttpClient(); }
  public function test_installer_page_loads_or_is_installed(): void {
    [$c,$b]=$this->http->get($this->base.'/install/index.php');
    $this->assertTrue(in_array($c,[200,302]));
  }
}
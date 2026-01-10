<?php

namespace Tests\Feature;

use App\Http\Requests\Customers\StoreCustomerRequest;
use App\Http\Requests\Retailers\StoreRetailerRequest;
use App\Models\Customer;
use App\Models\Retailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CustomerRetailerUniquenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_create_retailer_with_same_email_as_customer(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'test@example.com',
        ]);

        $request = new StoreRetailerRequest();
        $validator = Validator::make([
            'name' => 'Test Retailer',
            'document_type' => 'cnpj',
            'document_number' => '12345678000190',
            'email' => 'test@example.com', // Mesmo email do customer
            'password' => 'password123',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_cannot_create_customer_with_same_email_as_retailer(): void
    {
        $retailer = Retailer::factory()->create([
            'email' => 'retailer@example.com',
        ]);

        $request = new StoreCustomerRequest();
        $validator = Validator::make([
            'name' => 'Test Customer',
            'document_type' => 'cpf',
            'document_number' => '12345678901',
            'email' => 'retailer@example.com', // Mesmo email do retailer
            'password' => 'password123',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_cannot_create_retailer_with_same_cpf_as_customer(): void
    {
        $customer = Customer::factory()->create([
            'document_type' => 'cpf',
            'document_number' => '12345678901',
        ]);

        $request = new StoreRetailerRequest();
        $request->merge([
            'name' => 'Test Retailer',
            'document_type' => 'cpf',
            'document_number' => '12345678901', // Mesmo CPF do customer
            'email' => 'retailer@example.com',
            'password' => 'password123',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('document_number', $validator->errors()->toArray());
    }

    public function test_cannot_create_customer_with_same_cpf_as_retailer(): void
    {
        $retailer = Retailer::factory()->create([
            'document_type' => 'cpf',
            'document_number' => '98765432100',
        ]);

        $request = new StoreCustomerRequest();
        $request->merge([
            'name' => 'Test Customer',
            'document_type' => 'cpf',
            'document_number' => '98765432100', // Mesmo CPF do retailer
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('document_number', $validator->errors()->toArray());
    }

    public function test_cannot_create_retailer_with_same_cnpj_as_customer(): void
    {
        $customer = Customer::factory()->create([
            'document_type' => 'cnpj',
            'document_number' => '12345678000190',
        ]);

        $request = new StoreRetailerRequest();
        $request->merge([
            'name' => 'Test Retailer',
            'document_type' => 'cnpj',
            'document_number' => '12345678000190', // Mesmo CNPJ do customer
            'email' => 'retailer@example.com',
            'password' => 'password123',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('document_number', $validator->errors()->toArray());
    }

    public function test_can_create_customer_and_retailer_with_different_emails(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'customer@example.com',
        ]);

        $request = new StoreRetailerRequest();
        $validator = Validator::make([
            'name' => 'Test Retailer',
            'document_type' => 'cnpj',
            'document_number' => '12345678000190',
            'email' => 'retailer@example.com', // Email diferente
            'password' => 'password123',
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }

    public function test_can_create_customer_and_retailer_with_different_documents(): void
    {
        $customer = Customer::factory()->create([
            'document_type' => 'cpf',
            'document_number' => '12345678901',
        ]);

        $request = new StoreRetailerRequest();
        $validator = Validator::make([
            'name' => 'Test Retailer',
            'document_type' => 'cpf',
            'document_number' => '98765432100', // CPF diferente
            'email' => 'retailer@example.com',
            'password' => 'password123',
        ], $request->rules());

        $this->assertFalse($validator->fails());
    }
}

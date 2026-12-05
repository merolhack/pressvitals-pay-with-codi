"""Stack CDK: DynamoDB + 3 Lambdas Python 3.12 + API Gateway REST (sin VPC, sin NAT)."""
import os

from aws_cdk import CfnOutput, Duration, RemovalPolicy, Stack
from aws_cdk import aws_apigateway as apigw
from aws_cdk import aws_dynamodb as dynamodb
from aws_cdk import aws_lambda as _lambda
from aws_cdk import aws_logs as logs
from constructs import Construct

ENV_KEYS = ["PEY_API_KEY", "PEY_WEBHOOK_SECRET", "WP_SHARED_SECRET", "WP_CALLBACK_URL",
            "PEY_API_BASE_URL", "PEY_BANK_ACCOUNT_ID"]


class PeyCodiStack(Stack):
    def __init__(self, scope: Construct, construct_id: str, **kwargs) -> None:
        super().__init__(scope, construct_id, **kwargs)

        table = dynamodb.Table(
            self, "PeyCodiTransactions",
            table_name="PeyCodiTransactions",
            partition_key=dynamodb.Attribute(name="charge_id", type=dynamodb.AttributeType.STRING),
            billing_mode=dynamodb.BillingMode.PAY_PER_REQUEST,
            removal_policy=RemovalPolicy.DESTROY,
        )
        table.add_global_secondary_index(
            index_name="OrderIndex",
            partition_key=dynamodb.Attribute(name="wp_site_id", type=dynamodb.AttributeType.STRING),
            sort_key=dynamodb.Attribute(name="wp_order_id", type=dynamodb.AttributeType.STRING),
        )
        table.add_global_secondary_index(
            index_name="PeyRefIndex",
            partition_key=dynamodb.Attribute(name="pey_ref", type=dynamodb.AttributeType.STRING),
        )

        env = {k: os.environ[k] for k in ENV_KEYS if os.environ.get(k)}
        env["TABLE_NAME"] = table.table_name

        def make_fn(name: str, folder: str, timeout: int = 15) -> _lambda.Function:
            fn = _lambda.Function(
                self, name,
                runtime=_lambda.Runtime.PYTHON_3_12,
                handler=f"{folder}.handler.handler",
                code=_lambda.Code.from_asset(os.path.join(os.path.dirname(__file__), "..", "lambdas")),
                timeout=Duration.seconds(timeout),
                memory_size=256,
                environment=env,
                log_retention=logs.RetentionDays.ONE_WEEK,
            )
            table.grant_read_write_data(fn)
            return fn

        create_fn = make_fn("CreateChargeFn", "create_charge")
        webhook_fn = make_fn("PeyWebhookFn", "pey_webhook", 20)
        status_fn = make_fn("CheckStatusFn", "check_status")

        api = apigw.RestApi(self, "PeyCodiApi", rest_api_name="pressvitals-pey-codi",
                            deploy_options=apigw.StageOptions(stage_name="prod"))
        v1 = api.root.add_resource("v1")
        charges = v1.add_resource("charges")
        charges.add_method("POST", apigw.LambdaIntegration(create_fn))
        charges.add_resource("{charge_id}").add_method("GET", apigw.LambdaIntegration(status_fn))
        v1.add_resource("webhooks").add_resource("pey").add_method("POST", apigw.LambdaIntegration(webhook_fn))

        CfnOutput(self, "ApiUrl", value=api.url)
        CfnOutput(self, "PeyWebhookUrl", value=f"{api.url}v1/webhooks/pey")

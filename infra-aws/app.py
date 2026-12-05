#!/usr/bin/env python3
import os

import aws_cdk as cdk

from stacks.pey_codi_stack import PeyCodiStack

app = cdk.App()
PeyCodiStack(app, "PeyCodiStack", env=cdk.Environment(
    account=os.environ.get("CDK_DEFAULT_ACCOUNT"),
    region=os.environ.get("CDK_DEFAULT_REGION", "us-east-2"),
))
app.synth()
